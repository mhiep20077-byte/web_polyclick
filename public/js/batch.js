(() => {
    const BASE = window.FPOLY_BASE_URL || '';
    const CSRF = window.FPOLY_CSRF_TOKEN || '';

    const form = document.getElementById('batch-form');
    const filesInput = document.getElementById('batch-files');
    const fileCountLabel = document.getElementById('batch-file-count');
    const qualitySlider = document.getElementById('batch-quality');
    const qualityVal = document.getElementById('batch-q-val');
    const wmEnable = document.getElementById('batch-wm-enable');
    const wmOptions = document.getElementById('batch-wm-options');
    const submitBtn = document.getElementById('btn-batch-submit');
    const resultSection = document.getElementById('batch-result');
    const statsBody = document.getElementById('batch-stats-body');

    qualitySlider.addEventListener('input', () => {
        qualityVal.textContent = `${qualitySlider.value}%`;
    });

    wmEnable.addEventListener('change', () => {
        wmOptions.classList.toggle('hidden', !wmEnable.checked);
    });

    filesInput.addEventListener('change', () => {
        const count = filesInput.files.length;
        if (count > 20) {
            fileCountLabel.textContent = `Đã chọn ${count} ảnh (Vượt quá giới hạn 20 ảnh!).`;
            fileCountLabel.className = 'text-xs text-rose-400 mt-1.5';
        } else {
            fileCountLabel.textContent = `Đã chọn ${count} ảnh hợp lệ.`;
            fileCountLabel.className = 'text-xs text-emerald-400 mt-1.5';
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (filesInput.files.length === 0) return;
        if (filesInput.files.length > 20) {
            alert('Chỉ cho phép chọn tối đa 20 ảnh mỗi lượt.');
            return;
        }

        const formData = new FormData(form);
        formData.append('csrf_token', CSRF);

        submitBtn.disabled = true;
        submitBtn.textContent = '⏳ Đang nén và đóng gói ZIP...';

        try {
            const res = await fetch(`${BASE}/api/batch/process`, { method: 'POST', body: formData });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Lỗi xử lý hàng loạt');

            document.getElementById('batch-summary').textContent =
                `Đã xử lý ${data.count} ảnh • File: ${data.zip_filename} (${data.zip_size_kb} KB)`;
            const dl = document.getElementById('batch-zip-download');
            dl.href = data.zip_url;
            dl.setAttribute('download', data.zip_filename);

            statsBody.innerHTML = '';
            data.stats.forEach((row) => {
                const tr = document.createElement('tr');
                const badgeColor = row.reduction_pct >= 0 ? 'text-emerald-400' : 'text-amber-400';
                tr.innerHTML = `
                    <td class="py-2.5 px-3 font-medium">${row.name}</td>
                    <td class="py-2.5 px-3 font-mono text-xs text-slate-400">${row.dimensions}</td>
                    <td class="py-2.5 px-3">${row.original_kb} KB</td>
                    <td class="py-2.5 px-3 font-semibold text-white">${row.compressed_kb} KB</td>
                    <td class="py-2.5 px-3 font-semibold ${badgeColor}">${row.reduction_pct}%</td>
                `;
                statsBody.appendChild(tr);
            });

            resultSection.classList.remove('hidden');
        } catch (err) {
            alert(err.message);
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = '🚀 Xử lý & Đóng gói ZIP';
        }
    });
})();
