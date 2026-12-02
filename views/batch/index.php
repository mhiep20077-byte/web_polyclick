<?php
$pageTitle = 'Xử lý hàng loạt (ZIP) — Fpoly Click';
$activeNav = 'batch';
require VIEWS_PATH . '/layouts/header.php';
?>

<main class="flex-1 max-w-5xl w-full mx-auto px-4 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-white">Xử lý hàng loạt &amp; Nén ZIP</h1>
            <p class="text-sm text-slate-400">Chọn tối đa 20 ảnh để tự động Resize, chuyển đổi WebP/JPG, đóng dấu bản quyền và tải về 1 file ZIP.</p>
        </div>
    </div>

    <?php if (empty($zipAvailable)): ?>
        <div class="p-4 rounded-xl bg-rose-950/60 border border-rose-500/40 text-sm text-rose-200">
            Cảnh báo: PHP hiện tại chưa bật <code>extension=zip</code> trong <code>php.ini</code>. Vui lòng bật <code>extension=zip</code> và khởi động lại Apache/Laragon.
        </div>
    <?php endif; ?>

    <form id="batch-form" class="bg-[#0B1120] border border-slate-800 rounded-2xl p-6 space-y-5">
        <div>
            <label class="block text-sm font-medium text-slate-200 mb-2">1. Chọn danh sách ảnh (Tối đa 20 ảnh)</label>
            <input type="file" id="batch-files" name="images[]" multiple accept="image/jpeg,image/png,image/webp" required
                   class="w-full p-4 rounded-xl border-2 border-dashed border-slate-700 hover:border-[#FF5A1F] bg-slate-900/60 text-sm text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-[#FF5A1F] file:text-white file:font-medium hover:file:bg-[#E04812] cursor-pointer">
            <p id="batch-file-count" class="text-xs text-slate-400 mt-1.5">Chưa chọn tệp nào.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-800">
            <div>
                <label class="block text-xs text-slate-400 mb-1">Chiều rộng chuẩn (px, 0 = giữ nguyên)</label>
                <input type="number" name="target_width" value="1200" min="0" max="4000"
                       class="w-full px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
            </div>

            <div>
                <label class="block text-xs text-slate-400 mb-1">Định dạng đầu ra</label>
                <select name="format" class="w-full px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
                    <option value="webp" selected>WebP (Tối ưu Web/TMĐT)</option>
                    <option value="jpg">JPG</option>
                    <option value="png">PNG</option>
                </select>
            </div>

            <div>
                <label class="block text-xs text-slate-400 mb-1">Chất lượng nén (<span id="batch-q-val" class="text-[#FF5A1F]">80%</span>)</label>
                <input type="range" id="batch-quality" name="quality" min="10" max="100" value="80" class="w-full mt-2">
            </div>
        </div>

        <div class="pt-3 border-t border-slate-800 space-y-3">
            <label class="inline-flex items-center gap-2 text-sm text-slate-200 cursor-pointer">
                <input type="checkbox" id="batch-wm-enable" name="enable_watermark" value="1" class="rounded bg-slate-800 border-slate-600 text-[#FF5A1F]">
                Tự động đóng dấu chữ bản quyền (Watermark) lên tất cả ảnh
            </label>

            <div id="batch-wm-options" class="hidden grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" name="watermark_text" value="© Fpoly Click" placeholder="Nội dung watermark"
                       class="px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
                <select name="watermark_position" class="px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
                    <option value="bottom-right">Góc dưới phải</option>
                    <option value="bottom-left">Góc dưới trái</option>
                    <option value="top-right">Góc trên phải</option>
                    <option value="top-left">Góc trên trái</option>
                    <option value="center">Chính giữa</option>
                    <option value="tiled">Lặp chéo toàn ảnh</option>
                </select>
                <input type="number" name="watermark_opacity" value="70" min="10" max="100" placeholder="Độ mờ (%)"
                       class="px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
            </div>
        </div>

        <button type="submit" id="btn-batch-submit"
                class="w-full sm:w-auto px-6 py-3 rounded-xl bg-[#FF5A1F] hover:bg-[#E04812] text-white font-semibold text-sm shadow-lg shadow-[#FF5A1F]/25 transition">
            🚀 Xử lý &amp; Đóng gói ZIP
        </button>
    </form>

    <!-- Kết quả Batch -->
    <section id="batch-result" class="hidden bg-[#0B1120] border border-slate-800 rounded-2xl p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-white">Hoàn tất xử lý hàng loạt!</h2>
                <p id="batch-summary" class="text-sm text-slate-400"></p>
            </div>
            <a id="batch-zip-download" href="#" download
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition">
                ⬇ Tải file ZIP về máy
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 text-xs uppercase">
                        <th class="py-2.5 px-3">Tên file</th>
                        <th class="py-2.5 px-3">Kích thước</th>
                        <th class="py-2.5 px-3">Dung lượng gốc</th>
                        <th class="py-2.5 px-3">Sau nén</th>
                        <th class="py-2.5 px-3">Tỷ lệ giảm</th>
                    </tr>
                </thead>
                <tbody id="batch-stats-body" class="divide-y divide-slate-800/70 text-slate-200"></tbody>
            </table>
        </div>
    </section>
</main>

<script src="<?= htmlspecialchars(($baseUrl ?? '') . '/public/js/batch.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
