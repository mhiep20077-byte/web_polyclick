(() => {
    const BASE = window.FPOLY_BASE_URL || '';
    const CSRF = window.FPOLY_CSRF_TOKEN || '';

    const defaultParams = () => ({
        rotate: 0,
        flip: 'none',
        resize_width: null,
        resize_height: null,
        crop: null,
        brightness: 0,
        contrast: 0,
        blur: 0,
        sharpen: 0,
        preset: 'none',
        bg_color: '',
        watermark_text: '',
        watermark_size: 28,
        watermark_color: '#FFFFFF',
        watermark_position: 'bottom-right',
        watermark_opacity: 75,
        format: 'jpg',
        quality: 90,
    });

    const state = {
        originalName: '',
        originalPath: '',
        processedPath: '',
        originalUrl: '',
        previewUrl: '',
        origWidth: 0,
        origHeight: 0,
        currentWidth: 0,
        currentHeight: 0,
        format: 'jpg',
        bgRemovedSource: '',
        cropMode: false,
        comparingOriginal: false,
        originalBlobUrl: '',
        requestSeq: 0,
        debounceTimer: null,
        history: [],
        historyIndex: -1,
        params: defaultParams(),
    };

    const el = {
        uploadInput: document.getElementById('image-upload-input'),
        dropzone: document.getElementById('upload-dropzone'),
        previewWrapper: document.getElementById('preview-wrapper'),
        previewImg: document.getElementById('preview-image'),
        originalImg: document.getElementById('original-image'),
        cropOverlay: document.getElementById('crop-overlay'),
        cropSelection: document.getElementById('crop-selection'),
        btnCropMode: document.getElementById('btn-toggle-crop-mode'),
        btnUndo: document.getElementById('btn-undo'),
        btnRedo: document.getElementById('btn-redo'),
        btnClearWm: document.getElementById('btn-clear-watermark'),
        compareBadge: document.getElementById('compare-badge'),
        loader: document.getElementById('canvas-loader'),
        loaderText: document.getElementById('loader-text'),
        filename: document.getElementById('image-filename'),
        metaBadge: document.getElementById('image-meta-badge'),
        btnCompare: document.getElementById('btn-compare-toggle'),
        btnReset: document.getElementById('btn-reset-params'),
        btnApply: document.getElementById('btn-apply-edits'),
        btnDownload: document.getElementById('btn-download-image'),
        btnSave: document.getElementById('btn-save-project'),
        btnAiRemoveBg: document.getElementById('btn-ai-remove-bg'),
        btnApplyBgColor: document.getElementById('btn-apply-bg-color'),
    };

    function showToast(message, type = 'info') {
        const container = document.getElementById('toast-container');
        if (!container) return;
        const colors = {
            success: 'bg-emerald-900/90 border-emerald-500/50 text-emerald-100',
            error: 'bg-rose-900/90 border-rose-500/50 text-rose-100',
            info: 'bg-slate-800/95 border-slate-600 text-slate-100',
        };
        const toast = document.createElement('div');
        toast.className = `px-4 py-3 rounded-xl border text-sm shadow-xl backdrop-blur transition ${colors[type] || colors.info}`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    function setLoading(loading, text = 'Đang xử lý ảnh...') {
        el.loaderText.textContent = text;
        el.loader.classList.toggle('hidden', !loading);
    }

    function clearLiveCssPreview() {
        if (!el.previewImg) return;
        el.previewImg.style.filter = '';
        el.previewImg.style.transform = '';
    }

    // Hiệu ứng xem trước tức thì (CSS) khi đang kéo thanh trượt trước khi PHP GD render xong
    function applyLiveCssPreview() {
        if (!el.previewImg || (!state.originalPath && !state.processedPath)) return;
        const bright = parseInt(document.getElementById('param-brightness').value, 10) || 0;
        const contr = parseInt(document.getElementById('param-contrast').value, 10) || 0;
        const blur = parseInt(document.getElementById('param-blur').value, 10) || 0;
        const rot = parseInt(document.getElementById('param-rotate').value, 10) || 0;

        // Tính mức chênh lệch so với lần render PHP GD gần nhất để không bị cộng dồn filter
        const dBright = bright - (state.params.brightness || 0);
        const dContr = contr - (state.params.contrast || 0);
        const dBlur = Math.max(0, blur - (state.params.blur || 0));
        const dRot = rot - (state.params.rotate || 0);

        const filters = [];
        if (dBright !== 0) filters.push(`brightness(${Math.max(0.15, 1 + dBright / 100).toFixed(2)})`);
        if (dContr !== 0) filters.push(`contrast(${Math.max(0.15, 1 + dContr / 100).toFixed(2)})`);
        if (dBlur > 0) filters.push(`blur(${(dBlur * 0.9).toFixed(1)}px)`);

        el.previewImg.style.filter = filters.join(' ');
        el.previewImg.style.transform = dRot !== 0 ? `rotate(${dRot}deg)` : '';
    }

    function updateUndoRedoButtons() {
        if (el.btnUndo) el.btnUndo.disabled = state.historyIndex <= 0;
        if (el.btnRedo) el.btnRedo.disabled = state.historyIndex < 0 || state.historyIndex >= state.history.length - 1;
    }

    function pushHistorySnapshot() {
        const snap = {
            params: JSON.parse(JSON.stringify(state.params)),
            bgRemovedSource: state.bgRemovedSource,
        };
        const snapStr = JSON.stringify(snap);
        if (state.historyIndex >= 0 && JSON.stringify(state.history[state.historyIndex]) === snapStr) {
            updateUndoRedoButtons();
            return;
        }
        state.history = state.history.slice(0, state.historyIndex + 1);
        state.history.push(snap);
        if (state.history.length > 30) {
            state.history.shift();
        }
        state.historyIndex = state.history.length - 1;
        updateUndoRedoButtons();
    }

    function restoreHistoryAt(index) {
        if (index < 0 || index >= state.history.length) return;
        state.historyIndex = index;
        const snap = state.history[index];
        state.params = JSON.parse(JSON.stringify(snap.params));
        state.bgRemovedSource = snap.bgRemovedSource || '';
        clearLiveCssPreview();
        syncUIFromParams();
        updateUndoRedoButtons();
        applyEdits(true, false);
    }

    function scheduleAutoApply(delayMs = 280) {
        if (!state.originalPath && !state.bgRemovedSource) return;
        clearTimeout(state.debounceTimer);
        state.debounceTimer = setTimeout(() => {
            applyEdits(true);
        }, delayMs);
    }

    function enableControls(enabled) {
        [el.btnCompare, el.btnReset, el.btnApply, el.btnSave, el.btnAiRemoveBg, el.btnApplyBgColor, el.btnCropMode].forEach((btn) => {
            if (btn) btn.disabled = !enabled;
        });
        if (el.btnDownload) {
            el.btnDownload.classList.toggle('pointer-events-none', !enabled);
            el.btnDownload.classList.toggle('opacity-40', !enabled);
        }
    }

    function highlightPreset(presetName) {
        document.querySelectorAll('.preset-btn').forEach((b) => {
            const active = b.dataset.preset === presetName;
            b.classList.toggle('active', active);
            b.classList.toggle('bg-[#FF5A1F]/15', active);
            b.classList.toggle('text-[#FF5A1F]', active);
            b.classList.toggle('border-[#FF5A1F]/40', active);
            b.classList.toggle('bg-slate-800', !active);
            b.classList.toggle('text-slate-200', !active);
            b.classList.toggle('border-slate-700', !active);
        });
    }

    function syncUIFromParams() {
        const p = state.params;
        document.getElementById('param-rotate').value = p.rotate || 0;
        document.getElementById('val-rotate').textContent = `${p.rotate || 0}°`;
        document.getElementById('param-brightness').value = p.brightness || 0;
        document.getElementById('val-brightness').textContent = String(p.brightness || 0);
        document.getElementById('param-contrast').value = p.contrast || 0;
        document.getElementById('val-contrast').textContent = String(p.contrast || 0);
        document.getElementById('param-blur').value = p.blur || 0;
        document.getElementById('val-blur').textContent = String(p.blur || 0);
        document.getElementById('param-sharpen').value = p.sharpen || 0;
        document.getElementById('val-sharpen').textContent = String(p.sharpen || 0);

        document.getElementById('wm-text').value = p.watermark_text || '';
        document.getElementById('wm-size').value = p.watermark_size || 28;
        document.getElementById('wm-color').value = p.watermark_color || '#FFFFFF';
        document.getElementById('wm-position').value = p.watermark_position || 'bottom-right';
        document.getElementById('wm-opacity').value = p.watermark_opacity || 75;
        document.getElementById('val-wm-opacity').textContent = `${p.watermark_opacity || 75}%`;

        document.getElementById('export-format').value = p.format || 'jpg';
        document.getElementById('export-quality').value = p.quality || 90;
        document.getElementById('val-quality').textContent = `${p.quality || 90}%`;

        document.getElementById('param-resize-w').value = p.resize_width || state.origWidth || '';
        document.getElementById('param-resize-h').value = p.resize_height || state.origHeight || '';

        if (p.crop && p.crop.width && p.crop.height) {
            document.getElementById('crop-x').value = p.crop.x ?? 0;
            document.getElementById('crop-y').value = p.crop.y ?? 0;
            document.getElementById('crop-w').value = p.crop.width;
            document.getElementById('crop-h').value = p.crop.height;
        } else {
            ['crop-x', 'crop-y', 'crop-w', 'crop-h'].forEach((id) => {
                document.getElementById(id).value = '';
            });
        }

        if (p.bg_color) {
            document.getElementById('param-bg-color').value = p.bg_color;
        }
        highlightPreset(p.preset || 'none');
    }

    function setCropMode(active) {
        state.cropMode = active;
        if (el.cropOverlay) el.cropOverlay.classList.toggle('hidden', !active);
        if (el.cropSelection && !active) el.cropSelection.classList.add('hidden');
        if (el.btnCropMode) {
            el.btnCropMode.classList.toggle('bg-[#FF5A1F]', active);
            el.btnCropMode.classList.toggle('text-white', active);
            el.btnCropMode.classList.toggle('bg-slate-800', !active);
            el.btnCropMode.classList.toggle('text-[#FF5A1F]', !active);
            el.btnCropMode.textContent = active ? '✓ Đang chọn vùng cắt' : '📐 Kéo chọn vùng cắt';
        }
    }

    function setCompareOriginal(active) {
        state.comparingOriginal = active;
        if (el.previewImg && el.originalImg) {
            el.previewImg.classList.toggle('hidden', active);
            el.originalImg.classList.toggle('hidden', !active);
        }
        if (el.compareBadge) {
            el.compareBadge.classList.toggle('hidden', !active);
        }
        if (el.btnCompare) {
            el.btnCompare.classList.toggle('bg-[#FF5A1F]', active);
            el.btnCompare.classList.toggle('text-white', active);
            el.btnCompare.classList.toggle('border-[#FF5A1F]', active);
            el.btnCompare.classList.toggle('bg-slate-800', !active);
            el.btnCompare.classList.toggle('text-slate-200', !active);
            el.btnCompare.classList.toggle('border-slate-700', !active);
            el.btnCompare.textContent = active ? '👁️ Đang xem Ảnh gốc (Bấm để tắt)' : '👁️ So sánh Ảnh gốc';
        }
    }

    function updatePreviewUI(url, width, height, sizeKb, format) {
        const cleanUrl = url.split('?')[0];
        const freshUrl = `${cleanUrl}?t=${Date.now()}_${Math.floor(Math.random() * 10000)}`;
        state.previewUrl = freshUrl;
        state.currentWidth = width;
        state.currentHeight = height;
        state.format = format;

        el.dropzone.classList.add('hidden');
        el.previewWrapper.classList.remove('hidden');
        setCompareOriginal(false);
        clearLiveCssPreview();
        el.previewImg.src = freshUrl;

        el.metaBadge.textContent = `${width}×${height} px • ${sizeKb} KB • ${format.toUpperCase()}`;
        el.metaBadge.classList.remove('hidden');

        el.btnDownload.href = cleanUrl;
        el.btnDownload.setAttribute('download', `fpoly_click_${Date.now()}.${format}`);
        enableControls(true);
    }

    async function uploadFile(file) {
        if (!file) return;
        const formData = new FormData();
        formData.append('image', file);
        formData.append('csrf_token', CSRF);

        setLoading(true, 'Đang tải ảnh lên máy chủ...');
        try {
            const res = await fetch(`${BASE}/api/editor/upload`, { method: 'POST', body: formData });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Lỗi tải ảnh');

            state.originalName = data.original_name;
            state.originalPath = data.original_path;
            state.processedPath = data.processed_path;
            state.originalUrl = data.original_url.split('?')[0] + '?t=' + Date.now();
            if (state.originalBlobUrl) {
                URL.revokeObjectURL(state.originalBlobUrl);
            }
            state.originalBlobUrl = URL.createObjectURL(file);
            if (el.originalImg) {
                el.originalImg.src = state.originalBlobUrl;
            }
            state.origWidth = data.width;
            state.origHeight = data.height;
            state.bgRemovedSource = '';
            state.params = defaultParams();
            state.params.format = data.format;
            state.history = [];
            state.historyIndex = -1;

            const logoInput = document.getElementById('wm-logo-file');
            if (logoInput) logoInput.value = '';
            setCropMode(false);
            el.filename.textContent = data.original_name;
            syncUIFromParams();
            pushHistorySnapshot();

            updatePreviewUI(data.preview_url, data.width, data.height, data.size_kb, data.format);
            showToast('Tải ảnh lên thành công!', 'success');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setLoading(false);
        }
    }

    function collectParamsFromUI() {
        const rw = parseInt(document.getElementById('param-resize-w').value, 10);
        const rh = parseInt(document.getElementById('param-resize-h').value, 10);

        const cx = parseInt(document.getElementById('crop-x').value, 10);
        const cy = parseInt(document.getElementById('crop-y').value, 10);
        const cw = parseInt(document.getElementById('crop-w').value, 10);
        const ch = parseInt(document.getElementById('crop-h').value, 10);

        state.params.rotate = parseInt(document.getElementById('param-rotate').value, 10) || 0;
        const resizeChanged = (!isNaN(rw) && rw > 0 && !isNaN(rh) && rh > 0) && (rw !== state.origWidth || rh !== state.origHeight);
        state.params.resize_width = resizeChanged ? rw : null;
        state.params.resize_height = resizeChanged ? rh : null;
        state.params.crop = (!isNaN(cw) && cw > 0 && !isNaN(ch) && ch > 0)
            ? { x: isNaN(cx) ? 0 : cx, y: isNaN(cy) ? 0 : cy, width: cw, height: ch }
            : null;

        state.params.brightness = parseInt(document.getElementById('param-brightness').value, 10) || 0;
        state.params.contrast = parseInt(document.getElementById('param-contrast').value, 10) || 0;
        state.params.blur = parseInt(document.getElementById('param-blur').value, 10) || 0;
        state.params.sharpen = parseInt(document.getElementById('param-sharpen').value, 10) || 0;

        state.params.watermark_text = document.getElementById('wm-text').value.trim();
        state.params.watermark_size = parseInt(document.getElementById('wm-size').value, 10) || 28;
        state.params.watermark_color = document.getElementById('wm-color').value;
        state.params.watermark_position = document.getElementById('wm-position').value;
        state.params.watermark_opacity = parseInt(document.getElementById('wm-opacity').value, 10) || 75;

        state.params.format = document.getElementById('export-format').value;
        state.params.quality = parseInt(document.getElementById('export-quality').value, 10) || 90;
    }

    async function applyEdits(silent = false, recordHistory = true) {
        const source = state.bgRemovedSource || state.originalPath;
        if (!source) return;

        clearTimeout(state.debounceTimer);
        collectParamsFromUI();
        if (recordHistory) {
            pushHistorySnapshot();
        }
        setCropMode(false);

        const seq = ++state.requestSeq;
        const formData = new FormData();
        formData.append('csrf_token', CSRF);
        formData.append('source_path', source);
        formData.append('params', JSON.stringify(state.params));

        const logoInput = document.getElementById('wm-logo-file');
        if (logoInput && logoInput.files[0]) {
            formData.append('logo_watermark', logoInput.files[0]);
        }

        if (!silent) {
            setLoading(true, 'Đang xử lý ảnh bằng PHP GD...');
        }
        try {
            const res = await fetch(`${BASE}/api/editor/process`, { method: 'POST', body: formData });
            const data = await res.json();
            if (seq !== state.requestSeq) return; // Bỏ qua phản hồi cũ nếu người dùng tiếp tục kéo
            if (!data.success) throw new Error(data.message || 'Xử lý ảnh thất bại');

            state.processedPath = data.processed_path;
            updatePreviewUI(data.preview_url, data.width, data.height, data.size_kb, data.format);
            if (!silent) {
                showToast('Đã áp dụng chỉnh sửa!', 'success');
            }
        } catch (err) {
            if (seq === state.requestSeq) {
                clearLiveCssPreview();
                showToast(err.message, 'error');
            }
        } finally {
            if (seq === state.requestSeq) {
                setLoading(false);
            }
        }
    }

    // Interactive Drag-to-Crop on Image
    if (el.btnCropMode && el.cropOverlay && el.cropSelection) {
        let dragging = false;
        let startX = 0;
        let startY = 0;

        el.btnCropMode.addEventListener('click', () => {
            setCropMode(!state.cropMode);
            if (state.cropMode) {
                showToast('Kéo chuột trên ảnh để chọn vùng cắt, sau đó bấm "Áp dụng thay đổi".', 'info');
            }
        });

        el.cropOverlay.addEventListener('mousedown', (e) => {
            if (!state.cropMode) return;
            const rect = el.cropOverlay.getBoundingClientRect();
            dragging = true;
            startX = Math.max(0, Math.min(e.clientX - rect.left, rect.width));
            startY = Math.max(0, Math.min(e.clientY - rect.top, rect.height));
            el.cropSelection.classList.remove('hidden');
            el.cropSelection.style.left = `${startX}px`;
            el.cropSelection.style.top = `${startY}px`;
            el.cropSelection.style.width = '0px';
            el.cropSelection.style.height = '0px';
        });

        window.addEventListener('mousemove', (e) => {
            if (!dragging) return;
            const rect = el.cropOverlay.getBoundingClientRect();
            const curX = Math.max(0, Math.min(e.clientX - rect.left, rect.width));
            const curY = Math.max(0, Math.min(e.clientY - rect.top, rect.height));
            const left = Math.min(startX, curX);
            const top = Math.min(startY, curY);
            const width = Math.abs(curX - startX);
            const height = Math.abs(curY - startY);

            el.cropSelection.style.left = `${left}px`;
            el.cropSelection.style.top = `${top}px`;
            el.cropSelection.style.width = `${width}px`;
            el.cropSelection.style.height = `${height}px`;

            const scaleX = (state.origWidth || el.previewImg.naturalWidth || 1) / rect.width;
            const scaleY = (state.origHeight || el.previewImg.naturalHeight || 1) / rect.height;
            document.getElementById('crop-x').value = Math.round(left * scaleX);
            document.getElementById('crop-y').value = Math.round(top * scaleY);
            document.getElementById('crop-w').value = Math.max(1, Math.round(width * scaleX));
            document.getElementById('crop-h').value = Math.max(1, Math.round(height * scaleY));
        });

        window.addEventListener('mouseup', () => {
            dragging = false;
        });
    }

    // Tab switching
    document.querySelectorAll('.tool-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tool-tab').forEach((b) => {
                b.classList.remove('active', 'bg-[#FF5A1F]/15', 'text-[#FF5A1F]', 'border-[#FF5A1F]/30');
                b.classList.add('text-slate-300', 'border-transparent');
            });
            btn.classList.add('active', 'bg-[#FF5A1F]/15', 'text-[#FF5A1F]', 'border-[#FF5A1F]/30');
            btn.classList.remove('text-slate-300', 'border-transparent');

            const tab = btn.dataset.tab;
            document.querySelectorAll('.tool-panel').forEach((p) => p.classList.add('hidden'));
            const target = document.getElementById(`panel-${tab}`);
            if (target) target.classList.remove('hidden');
        });
    });

    // Dropzone & File Input
    el.dropzone.addEventListener('click', () => el.uploadInput.click());
    el.uploadInput.addEventListener('change', (e) => uploadFile(e.target.files[0]));

    el.dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        el.dropzone.classList.add('border-[#FF5A1F]');
    });
    el.dropzone.addEventListener('dragleave', () => el.dropzone.classList.remove('border-[#FF5A1F]'));
    el.dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        el.dropzone.classList.remove('border-[#FF5A1F]');
        if (e.dataTransfer.files[0]) uploadFile(e.dataTransfer.files[0]);
    });

    // Live slider label + CSS instant preview + auto-apply PHP GD khi thả tay!
    const sliderBindings = [
        ['param-rotate', 'val-rotate', '°', true],
        ['param-brightness', 'val-brightness', '', true],
        ['param-contrast', 'val-contrast', '', true],
        ['param-blur', 'val-blur', '', true],
        ['param-sharpen', 'val-sharpen', '', false],
        ['wm-opacity', 'val-wm-opacity', '%', false],
        ['export-quality', 'val-quality', '%', false],
    ];
    sliderBindings.forEach(([inputId, labelId, suffix, useCssPreview]) => {
        const inp = document.getElementById(inputId);
        const lbl = document.getElementById(labelId);
        if (inp && lbl) {
            inp.addEventListener('input', () => {
                lbl.textContent = inp.value + suffix;
                if (useCssPreview) applyLiveCssPreview();
            });
            inp.addEventListener('change', () => {
                scheduleAutoApply(120);
            });
        }
    });

    // Tự động áp dụng khi đổi định dạng xuất hoặc thông số watermark
    ['export-format', 'wm-position', 'wm-color', 'wm-size', 'wm-logo-file'].forEach((id) => {
        const node = document.getElementById(id);
        if (node) {
            node.addEventListener('change', () => scheduleAutoApply(150));
        }
    });
    const wmTextInput = document.getElementById('wm-text');
    if (wmTextInput) {
        wmTextInput.addEventListener('input', () => scheduleAutoApply(450));
    }

    // Keep aspect ratio on resize
    const resizeW = document.getElementById('param-resize-w');
    const resizeH = document.getElementById('param-resize-h');
    const keepRatio = document.getElementById('param-keep-ratio');
    resizeW.addEventListener('input', () => {
        if (keepRatio.checked && state.origWidth > 0) {
            const w = parseInt(resizeW.value, 10);
            if (w > 0) resizeH.value = Math.round((w * state.origHeight) / state.origWidth);
        }
    });
    resizeH.addEventListener('input', () => {
        if (keepRatio.checked && state.origHeight > 0) {
            const h = parseInt(resizeH.value, 10);
            if (h > 0) resizeW.value = Math.round((h * state.origWidth) / state.origHeight);
        }
    });

    // Quick rotate & flip
    document.querySelectorAll('.btn-quick-rotate').forEach((btn) => {
        btn.addEventListener('click', () => {
            const delta = parseInt(btn.dataset.rotate, 10);
            const slider = document.getElementById('param-rotate');
            let next = ((parseInt(slider.value, 10) || 0) + delta) % 360;
            if (next > 180) next -= 360;
            if (next < -180) next += 360;
            slider.value = next;
            document.getElementById('val-rotate').textContent = `${next}°`;
            applyEdits();
        });
    });

    document.querySelectorAll('.btn-quick-flip').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.flip;
            state.params.flip = state.params.flip === mode ? 'none' : mode;
            applyEdits();
        });
    });

    // Preset buttons — bấm "Gốc" sẽ reset toàn bộ Màu sắc & Bộ lọc về 0!
    document.querySelectorAll('.preset-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const preset = btn.dataset.preset;
            highlightPreset(preset);
            state.params.preset = preset;

            if (preset === 'none') {
                state.params.brightness = 0;
                state.params.contrast = 0;
                state.params.blur = 0;
                state.params.sharpen = 0;
                ['param-brightness', 'param-contrast', 'param-blur', 'param-sharpen'].forEach((id) => {
                    document.getElementById(id).value = 0;
                });
                ['val-brightness', 'val-contrast', 'val-blur', 'val-sharpen'].forEach((id) => {
                    document.getElementById(id).textContent = '0';
                });
                clearLiveCssPreview();
            }
            applyEdits();
        });
    });

    // Before / After compare (Bấm để bật/tắt tức thì 0ms, không cần giữ chuột!)
    if (el.btnCompare) {
        el.btnCompare.addEventListener('click', () => {
            if (!state.originalUrl && !state.originalBlobUrl) return;
            setCompareOriginal(!state.comparingOriginal);
        });
    }

    // Undo / Redo buttons & Keyboard Shortcuts (Ctrl+Z / Ctrl+Y)
    if (el.btnUndo) {
        el.btnUndo.addEventListener('click', () => {
            if (state.historyIndex > 0) {
                restoreHistoryAt(state.historyIndex - 1);
                showToast('Đã hoàn tác thao tác trước (Undo)', 'info');
            }
        });
    }
    if (el.btnRedo) {
        el.btnRedo.addEventListener('click', () => {
            if (state.historyIndex < state.history.length - 1) {
                restoreHistoryAt(state.historyIndex + 1);
                showToast('Đã làm lại thao tác (Redo)', 'info');
            }
        });
    }
    window.addEventListener('keydown', (e) => {
        if (!e.ctrlKey || ['INPUT', 'TEXTAREA'].includes(document.activeElement?.tagName)) return;
        if (e.key.toLowerCase() === 'z' && !e.shiftKey && state.historyIndex > 0) {
            e.preventDefault();
            restoreHistoryAt(state.historyIndex - 1);
            showToast('Đã hoàn tác (Ctrl+Z)', 'info');
        } else if ((e.key.toLowerCase() === 'y' || (e.key.toLowerCase() === 'z' && e.shiftKey)) && state.historyIndex < state.history.length - 1) {
            e.preventDefault();
            restoreHistoryAt(state.historyIndex + 1);
            showToast('Đã làm lại (Ctrl+Y)', 'info');
        }
    });

    // Nút xóa riêng chữ & logo bản quyền
    if (el.btnClearWm) {
        el.btnClearWm.addEventListener('click', () => {
            document.getElementById('wm-text').value = '';
            const logoInput = document.getElementById('wm-logo-file');
            if (logoInput) logoInput.value = '';
            state.params.watermark_text = '';
            applyEdits();
            showToast('Đã xóa dấu bản quyền!', 'info');
        });
    }

    // Reset all params -> quay về 100% ảnh gốc ban đầu
    el.btnReset.addEventListener('click', () => {
        if (!state.originalPath) return;
        state.bgRemovedSource = '';
        state.params = defaultParams();
        state.params.format = state.format || 'jpg';
        const logoInput = document.getElementById('wm-logo-file');
        if (logoInput) logoInput.value = '';
        setCropMode(false);
        clearLiveCssPreview();
        syncUIFromParams();
        if (state.originalUrl) {
            el.previewImg.src = state.originalUrl;
        }
        applyEdits();
        showToast('Đã khôi phục về ảnh gốc!', 'info');
    });

    el.btnApply.addEventListener('click', () => applyEdits(false));

    // AI Remove Background
    el.btnAiRemoveBg.addEventListener('click', async () => {
        if (!state.originalPath) return;
        const formData = new FormData();
        formData.append('csrf_token', CSRF);
        formData.append('source_path', state.processedPath || state.originalPath);

        setLoading(true, 'Đang tách phông nền AI...');
        try {
            const res = await fetch(`${BASE}/api/editor/remove-bg`, { method: 'POST', body: formData });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'AI xử lý thất bại');

            state.bgRemovedSource = data.processed_path;
            state.processedPath = data.processed_path;
            document.getElementById('export-format').value = 'png';
            state.params.format = 'png';
            pushHistorySnapshot();
            updatePreviewUI(data.preview_url, data.width, data.height, data.size_kb, 'png');
            showToast(data.notice || 'Đã tách phông nền thành công!', 'success');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setLoading(false);
        }
    });

    document.querySelectorAll('.btn-bg-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!state.originalPath && !state.bgRemovedSource) return;
            const bg = btn.dataset.bg || '';
            state.params.bg_color = bg;
            if (bg) document.getElementById('param-bg-color').value = bg;
            applyEdits();
        });
    });

    el.btnApplyBgColor.addEventListener('click', () => {
        state.params.bg_color = document.getElementById('param-bg-color').value;
        applyEdits();
    });

    // Save Project to My History
    el.btnSave.addEventListener('click', async () => {
        if (!window.FPOLY_IS_LOGGED_IN) {
            showToast('Vui lòng đăng nhập để lưu dự án vào kho cá nhân.', 'info');
            setTimeout(() => { window.location.href = `${BASE}/login`; }, 1200);
            return;
        }
        if (!state.processedPath) return;

        const customName = prompt('Nhập tên dự án để lưu vào kho:', state.originalName || 'Fpoly Click Project');
        if (customName === null) return;

        collectParamsFromUI();
        const formData = new FormData();
        formData.append('csrf_token', CSRF);
        formData.append('original_name', customName.trim() || state.originalName);
        formData.append('original_path', state.originalPath);
        formData.append('processed_path', state.processedPath);
        formData.append('file_format', state.format);
        formData.append('width', state.currentWidth);
        formData.append('height', state.currentHeight);
        formData.append('edit_params_json', JSON.stringify(state.params));

        setLoading(true, 'Đang lưu dự án vào kho của tôi...');
        try {
            const res = await fetch(`${BASE}/api/editor/save`, { method: 'POST', body: formData });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Không thể lưu dự án');
            showToast(data.message, 'success');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setLoading(false);
        }
    });

    // Load initial project when clicking "Chỉnh sửa tiếp" from History
    if (window.FPOLY_INITIAL_PROJECT) {
        const p = window.FPOLY_INITIAL_PROJECT;
        state.originalName = p.original_name;
        state.originalPath = p.original_path;
        state.processedPath = p.processed_path;
        state.originalUrl = `${BASE}/${p.original_path}?t=${Date.now()}`;
        if (el.originalImg) {
            el.originalImg.src = state.originalUrl;
        }
        state.origWidth = parseInt(p.orig_width || p.width, 10) || 0;
        state.origHeight = parseInt(p.orig_height || p.height, 10) || 0;
        el.filename.textContent = p.original_name;

        state.params = defaultParams();
        try {
            const saved = JSON.parse(p.edit_params_json || '{}');
            Object.assign(state.params, saved);
        } catch (_) {}
        state.params.format = p.file_format || state.params.format || 'jpg';
        syncUIFromParams();
        state.history = [];
        state.historyIndex = -1;
        pushHistorySnapshot();

        updatePreviewUI(`${BASE}/${p.processed_path}?t=${Date.now()}`, p.width, p.height, p.file_size_kb, p.file_format);
    }
})();
