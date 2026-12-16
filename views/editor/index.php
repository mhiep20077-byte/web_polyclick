<?php
$pageTitle = 'Fpoly Click — Studio Chỉnh Ảnh Trực Tuyến';
$activeNav = 'editor';
require VIEWS_PATH . '/layouts/header.php';
?>

<main class="flex-1 flex flex-col lg:flex-row max-w-[1600px] w-full mx-auto overflow-hidden">
    <!-- CỘT TRÁI: Thanh công cụ -->
    <aside class="w-full lg:w-64 bg-[#0B1120] border-b lg:border-b-0 lg:border-r border-slate-800 p-3 flex lg:flex-col gap-1.5 overflow-x-auto shrink-0">
        <div class="hidden lg:block px-2 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            Công cụ Studio
        </div>

        <button type="button" data-tab="transform" class="tool-tab active flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium bg-[#FF5A1F]/15 text-[#FF5A1F] border border-[#FF5A1F]/30 whitespace-nowrap transition">
            <span>✂️</span> Biến đổi &amp; Cắt
        </button>

        <button type="button" data-tab="adjust" class="tool-tab flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/80 border border-transparent whitespace-nowrap transition">
            <span>🎨</span> Màu sắc &amp; Bộ lọc
        </button>

        <button type="button" data-tab="watermark" class="tool-tab flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/80 border border-transparent whitespace-nowrap transition">
            <span>©️</span> Đóng dấu Bản quyền
        </button>

        <button type="button" data-tab="ai" class="tool-tab flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/80 border border-transparent whitespace-nowrap transition">
            <span>✨</span> AI Xóa phông nền
        </button>

        <div class="hidden lg:block mt-auto pt-4 border-t border-slate-800 space-y-2">
            <label for="image-upload-input" class="w-full cursor-pointer flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-medium border border-slate-700 transition">
                <span>📁</span> Tải ảnh mới (Max 15MB)
            </label>
            <input type="file" id="image-upload-input" accept="image/jpeg,image/png,image/webp" class="hidden">
            <p class="text-[11px] text-slate-500 text-center">Hỗ trợ JPG, PNG, WebP. Tự dọn file tạm sau 24h.</p>
        </div>
    </aside>

    <!-- CỘT GIỮA: Khung xem ảnh trung tâm -->
    <section class="flex-1 flex flex-col bg-[#0F172A] min-h-[420px] lg:min-h-[calc(100vh-3.5rem)] relative">
        <!-- Thanh trạng thái ảnh -->
        <div class="h-12 border-b border-slate-800 px-4 flex items-center justify-between gap-3 bg-[#0F172A]/80">
            <div class="flex items-center gap-3 text-xs text-slate-400">
                <span id="image-filename" class="font-medium text-slate-200 truncate max-w-[180px] sm:max-w-xs">Chưa chọn ảnh</span>
                <span id="image-meta-badge" class="hidden px-2 py-0.5 rounded-md bg-slate-800 text-slate-300 border border-slate-700 font-mono">
                    0x0 • 0 KB
                </span>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                <label for="image-upload-input" class="lg:hidden cursor-pointer px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                    📁 Chọn ảnh
                </label>
                <button type="button" id="btn-undo" disabled title="Hoàn tác (Ctrl+Z)"
                        class="disabled:opacity-35 disabled:cursor-not-allowed px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                    ↩ Hoàn tác
                </button>
                <button type="button" id="btn-redo" disabled title="Làm lại (Ctrl+Y)"
                        class="disabled:opacity-35 disabled:cursor-not-allowed px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                    ↪ Làm lại
                </button>
                <button type="button" id="btn-compare-toggle" disabled
                        class="disabled:opacity-40 disabled:cursor-not-allowed px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                    👁️ So sánh Ảnh gốc
                </button>
                <button type="button" id="btn-reset-params" disabled
                        class="disabled:opacity-40 disabled:cursor-not-allowed px-3 py-1.5 rounded-lg text-xs font-medium bg-rose-950/60 hover:bg-rose-900/80 text-rose-200 border border-rose-500/30 transition">
                    ↺ Về ảnh gốc
                </button>
            </div>
        </div>

        <!-- Vùng hiển thị ảnh / Dropzone -->
        <div id="canvas-stage" class="flex-1 p-4 sm:p-6 flex items-center justify-center relative overflow-auto checkerboard-bg">
            <!-- Dropzone khi chưa có ảnh -->
            <div id="upload-dropzone" class="max-w-md w-full border-2 border-dashed border-slate-700 hover:border-[#FF5A1F] rounded-2xl p-8 text-center bg-[#0B1120]/80 backdrop-blur transition cursor-pointer">
                <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-[#FF5A1F]/15 text-[#FF5A1F] flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                </div>
                <h2 class="text-lg font-semibold text-white mb-1">Kéo thả ảnh vào đây</h2>
                <p class="text-sm text-slate-400 mb-4">Hoặc nhấn để chọn tệp JPG, PNG, WebP (tối đa 15MB)</p>
                <span class="inline-flex items-center px-4 py-2 rounded-xl bg-[#FF5A1F] hover:bg-[#E04812] text-white text-sm font-medium transition">
                    Chọn ảnh từ máy tính
                </span>
            </div>

            <!-- Ảnh xem trước -->
            <div id="preview-wrapper" class="hidden relative max-w-full max-h-full inline-flex items-center justify-center">
                <img id="preview-image" src="" alt="Preview" draggable="false" class="max-w-full max-h-[72vh] object-contain rounded-lg shadow-2xl border border-slate-700/80 select-none">
                <img id="original-image" src="" alt="Original" draggable="false" class="hidden max-w-full max-h-[72vh] object-contain rounded-lg shadow-2xl border-2 border-[#FF5A1F] select-none">
                <div id="crop-overlay" class="hidden absolute inset-0 cursor-crosshair z-10 rounded-lg bg-black/25">
                    <div id="crop-selection" class="hidden absolute border-2 border-[#FF5A1F] bg-[#FF5A1F]/15 shadow-[0_0_0_9999px_rgba(0,0,0,0.45)] pointer-events-none"></div>
                </div>
                <span id="compare-badge" class="hidden absolute top-3 left-3 px-2.5 py-1 rounded-md bg-[#FF5A1F] text-white text-xs font-bold shadow-lg z-20">
                    ĐANG XEM ẢNH GỐC
                </span>
            </div>

            <!-- Loading overlay -->
            <div id="canvas-loader" class="hidden absolute inset-0 bg-[#0B1120]/70 backdrop-blur-sm flex flex-col items-center justify-center z-20">
                <div class="w-10 h-10 border-4 border-slate-700 border-t-[#FF5A1F] rounded-full animate-spin mb-3"></div>
                <p id="loader-text" class="text-sm font-medium text-slate-200">Đang xử lý ảnh bằng PHP GD...</p>
            </div>
        </div>
    </section>

    <!-- CỘT PHẢI: Bảng thông số & Xuất file -->
    <aside class="w-full lg:w-80 bg-[#0B1120] border-t lg:border-t-0 lg:border-l border-slate-800 p-4 flex flex-col gap-4 overflow-y-auto shrink-0">
        <!-- TAB 1: Biến đổi & Cắt -->
        <div id="panel-transform" class="tool-panel space-y-4">
            <h3 class="text-sm font-semibold text-white border-b border-slate-800 pb-2">Biến đổi &amp; Cắt ảnh</h3>

            <div>
                <label class="block text-xs text-slate-400 mb-1.5">Xoay &amp; Lật nhanh</label>
                <div class="grid grid-cols-4 gap-1.5">
                    <button type="button" data-rotate="-90" class="btn-quick-rotate px-2 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 border border-slate-700">↺ -90°</button>
                    <button type="button" data-rotate="90" class="btn-quick-rotate px-2 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 border border-slate-700">↻ +90°</button>
                    <button type="button" data-flip="horizontal" class="btn-quick-flip px-2 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 border border-slate-700">⇄ Ngang</button>
                    <button type="button" data-flip="vertical" class="btn-quick-flip px-2 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 border border-slate-700">⇅ Dọc</button>
                </div>
            </div>

            <div>
                <div class="flex justify-between text-xs mb-1">
                    <span class="text-slate-400">Góc xoay hiện tại</span>
                    <span id="val-rotate" class="text-[#FF5A1F] font-mono">0°</span>
                </div>
                <input type="range" id="param-rotate" min="-180" max="180" step="1" value="0" class="w-full">
            </div>

            <div class="pt-2 border-t border-slate-800">
                <label class="block text-xs text-slate-400 mb-1.5">Thay đổi kích thước (Resize px)</label>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-[11px] text-slate-500">Rộng (Width)</span>
                        <input type="number" id="param-resize-w" min="1" max="8000" placeholder="Auto"
                               class="w-full mt-0.5 px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white focus:border-[#FF5A1F] focus:outline-none">
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-500">Cao (Height)</span>
                        <input type="number" id="param-resize-h" min="1" max="8000" placeholder="Auto"
                               class="w-full mt-0.5 px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white focus:border-[#FF5A1F] focus:outline-none">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 mt-2 text-xs text-slate-400 cursor-pointer">
                    <input type="checkbox" id="param-keep-ratio" checked class="rounded bg-slate-800 border-slate-600 text-[#FF5A1F]">
                    Giữ nguyên tỷ lệ khung hình
                </label>
            </div>

            <div class="pt-2 border-t border-slate-800 space-y-2">
                <div class="flex items-center justify-between">
                    <label class="block text-xs text-slate-400">Cắt ảnh theo tọa độ (Crop px)</label>
                    <button type="button" id="btn-toggle-crop-mode" disabled
                            class="disabled:opacity-40 px-2 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-[11px] text-[#FF5A1F] border border-slate-700 transition">
                        📐 Kéo chọn vùng cắt
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <input type="number" id="crop-x" min="0" placeholder="X (0)" class="px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-white">
                    <input type="number" id="crop-y" min="0" placeholder="Y (0)" class="px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-white">
                    <input type="number" id="crop-w" min="1" placeholder="Rộng" class="px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-white">
                    <input type="number" id="crop-h" min="1" placeholder="Cao" class="px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-white">
                </div>
            </div>
        </div>

        <!-- TAB 2: Màu sắc & Bộ lọc -->
        <div id="panel-adjust" class="tool-panel hidden space-y-4">
            <h3 class="text-sm font-semibold text-white border-b border-slate-800 pb-2">Hiệu chỉnh màu &amp; Bộ lọc</h3>

            <div class="space-y-3">
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-400">Độ sáng (Brightness)</span>
                        <span id="val-brightness" class="text-[#FF5A1F] font-mono">0</span>
                    </div>
                    <input type="range" id="param-brightness" min="-100" max="100" value="0" class="w-full">
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-400">Độ tương phản (Contrast)</span>
                        <span id="val-contrast" class="text-[#FF5A1F] font-mono">0</span>
                    </div>
                    <input type="range" id="param-contrast" min="-100" max="100" value="0" class="w-full">
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-400">Độ mờ (Gaussian Blur)</span>
                        <span id="val-blur" class="text-[#FF5A1F] font-mono">0</span>
                    </div>
                    <input type="range" id="param-blur" min="0" max="15" value="0" class="w-full">
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-400">Độ sắc nét (Sharpen)</span>
                        <span id="val-sharpen" class="text-[#FF5A1F] font-mono">0</span>
                    </div>
                    <input type="range" id="param-sharpen" min="0" max="10" value="0" class="w-full">
                </div>
            </div>

            <div class="pt-2 border-t border-slate-800">
                <label class="block text-xs text-slate-400 mb-2">Bộ lọc màu (Presets)</label>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    <button type="button" data-preset="none" class="preset-btn active px-2.5 py-2 rounded-lg bg-[#FF5A1F]/15 text-[#FF5A1F] border border-[#FF5A1F]/40">Gốc</button>
                    <button type="button" data-preset="grayscale" class="preset-btn px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">Đen trắng</button>
                    <button type="button" data-preset="sepia" class="preset-btn px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">Sepia Cổ điển</button>
                    <button type="button" data-preset="invert" class="preset-btn px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">Âm bản</button>
                    <button type="button" data-preset="cool_blue" class="preset-btn px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">Cool Blue</button>
                    <button type="button" data-preset="warm_vintage" class="preset-btn px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">Warm Vintage</button>
                </div>
            </div>
        </div>

        <!-- TAB 3: Đóng dấu Bản quyền (Watermark) -->
        <div id="panel-watermark" class="tool-panel hidden space-y-4">
            <h3 class="text-sm font-semibold text-white border-b border-slate-800 pb-2">Đóng dấu Bản quyền</h3>

            <div class="space-y-3">
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Chữ bản quyền (Text Watermark)</label>
                    <input type="text" id="wm-text" placeholder="VD: © Fpoly Click"
                           class="w-full px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white focus:border-[#FF5A1F] focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Cỡ chữ (px)</label>
                        <input type="number" id="wm-size" min="10" max="120" value="28"
                               class="w-full px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Màu chữ</label>
                        <input type="color" id="wm-color" value="#FFFFFF" class="w-full h-9 rounded-lg bg-slate-900 border border-slate-700 cursor-pointer">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Vị trí hiển thị</label>
                    <select id="wm-position" class="w-full px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
                        <option value="bottom-right">Góc dưới phải</option>
                        <option value="bottom-left">Góc dưới trái</option>
                        <option value="top-right">Góc trên phải</option>
                        <option value="top-left">Góc trên trái</option>
                        <option value="center">Chính giữa ảnh</option>
                        <option value="tiled">Lặp chéo toàn ảnh (Tiled)</option>
                    </select>
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-400">Độ mờ (Opacity)</span>
                        <span id="val-wm-opacity" class="text-[#FF5A1F] font-mono">75%</span>
                    </div>
                    <input type="range" id="wm-opacity" min="10" max="100" value="75" class="w-full">
                </div>

                <div class="pt-2 border-t border-slate-800 space-y-2">
                    <label class="block text-xs text-slate-400">Hoặc chèn Logo PNG</label>
                    <input type="file" id="wm-logo-file" accept="image/png,image/webp" class="w-full text-xs text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700">
                    <button type="button" id="btn-clear-watermark"
                            class="w-full py-1.5 px-3 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-rose-300 border border-slate-700 transition">
                        ✕ Xóa chữ &amp; logo bản quyền
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB 4: AI Xóa phông nền -->
        <div id="panel-ai" class="tool-panel hidden space-y-4">
            <h3 class="text-sm font-semibold text-white border-b border-slate-800 pb-2">AI Xóa phông nền</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                Sử dụng PHP cURL kết nối tới Remove.bg API ở phía server (giấu kín API Key) để tách nền PNG trong suốt.
            </p>

            <?php if (empty($aiConfigured)): ?>
                <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-300">
                    Chưa có <code>REMOVE_BG_API_KEY</code> — hệ thống sẽ tự động chạy <strong>Chế độ AI Demo (Local GD)</strong>.
                </div>
            <?php endif; ?>

            <button type="button" id="btn-ai-remove-bg" disabled
                    class="w-full disabled:opacity-40 disabled:cursor-not-allowed py-2.5 px-4 rounded-xl bg-gradient-to-r from-[#FF5A1F] to-orange-500 hover:opacity-90 text-white text-sm font-semibold shadow-lg shadow-[#FF5A1F]/20 transition">
                ✨ Tách nền AI ngay
            </button>

            <div class="pt-2 border-t border-slate-800 space-y-2.5">
                <label class="block text-xs text-slate-400">Thay nền mới (sau khi tách nền)</label>
                <div class="grid grid-cols-3 gap-1.5 text-[11px]">
                    <button type="button" data-bg="" class="btn-bg-preset py-1.5 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">Trong suốt</button>
                    <button type="button" data-bg="#FFFFFF" class="btn-bg-preset py-1.5 px-2 rounded-lg bg-white text-slate-900 font-medium hover:opacity-90">Trắng hồ sơ</button>
                    <button type="button" data-bg="#2563EB" class="btn-bg-preset py-1.5 px-2 rounded-lg bg-blue-600 text-white font-medium hover:bg-blue-500">Xanh ảnh thẻ</button>
                </div>
                <div class="flex items-center gap-2">
                    <input type="color" id="param-bg-color" value="#0F172A" class="w-12 h-9 rounded-lg bg-slate-900 border border-slate-700 cursor-pointer">
                    <button type="button" id="btn-apply-bg-color" disabled
                            class="flex-1 disabled:opacity-40 py-2 px-3 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-medium text-white border border-slate-700">
                        Phủ màu tự chọn
                    </button>
                </div>
            </div>
        </div>

        <!-- Nút Áp dụng & Khu vực Xuất file -->
        <div class="mt-auto pt-4 border-t border-slate-800 space-y-3">
            <button type="button" id="btn-apply-edits" disabled
                    class="w-full disabled:opacity-40 disabled:cursor-not-allowed py-2.5 px-4 rounded-xl bg-[#FF5A1F] hover:bg-[#E04812] text-white text-sm font-semibold shadow-lg shadow-[#FF5A1F]/25 transition">
                ⚡ Áp dụng thay đổi
            </button>

            <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 space-y-3">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">Định dạng xuất</label>
                        <select id="export-format" class="w-full px-2.5 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-xs text-white">
                            <option value="jpg">JPG</option>
                            <option value="png">PNG (Trong suốt)</option>
                            <option value="webp">WebP (Nhẹ nhất)</option>
                        </select>
                    </div>
                    <div>
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Chất lượng</span>
                            <span id="val-quality" class="text-[#FF5A1F] font-mono">90%</span>
                        </div>
                        <input type="range" id="export-quality" min="10" max="100" value="90" class="w-full mt-1">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2">
                    <a id="btn-download-image" href="#" download
                       class="pointer-events-none opacity-40 w-full py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold text-center transition">
                        ⬇ Tải ảnh về máy
                    </a>

                    <button type="button" id="btn-save-project" disabled
                            class="disabled:opacity-40 disabled:cursor-not-allowed w-full py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition">
                        💾 Lưu vào kho của tôi
                    </button>
                </div>
            </div>
        </div>
    </aside>
</main>

<script>
    window.FPOLY_INITIAL_PROJECT = <?= json_encode($initialProject ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= htmlspecialchars(($baseUrl ?? '') . '/public/js/editor.js?v=20261216_3', ENT_QUOTES, 'UTF-8') ?>"></script>
<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
