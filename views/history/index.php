<?php
$pageTitle = 'Dự án của tôi — Fpoly Click';
$activeNav = 'history';
require VIEWS_PATH . '/layouts/header.php';
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">Dự án của tôi</h1>
            <p class="text-sm text-slate-400">Kho lưu trữ ảnh đã xử lý và thông số chỉnh sửa để mở lại bất cứ lúc nào.</p>
        </div>
        <a href="<?= $esc(($baseUrl ?? '') . '/') ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#FF5A1F] hover:bg-[#E04812] text-white text-sm font-semibold transition">
            + Tạo dự án mới
        </a>
    </div>

    <?php if (!empty($dbError)): ?>
        <div class="p-4 rounded-xl bg-rose-950/70 border border-rose-500/40 text-sm text-rose-200">
            <?= $esc($dbError) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($projects)): ?>
        <div class="bg-[#0B1120] border border-slate-800 rounded-2xl p-12 text-center">
            <p class="text-slate-400 mb-4">Bạn chưa lưu dự án ảnh nào vào kho cá nhân.</p>
            <a href="<?= $esc(($baseUrl ?? '') . '/') ?>" class="inline-flex px-5 py-2.5 rounded-xl bg-[#FF5A1F] text-white text-sm font-semibold">
                Mở Studio ngay
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            <?php foreach ($projects as $p): ?>
                <?php $imgUrl = ($baseUrl ?? '') . '/' . $p['processed_path']; ?>
                <article class="project-card bg-[#0B1120] border border-slate-800 rounded-2xl overflow-hidden flex flex-col hover:border-slate-700 transition" data-id="<?= (int) $p['id'] ?>">
                    <div class="h-48 checkerboard-bg flex items-center justify-center overflow-hidden p-2">
                        <img src="<?= $esc($imgUrl) ?>" alt="<?= $esc($p['original_name']) ?>" class="max-h-full max-w-full object-contain rounded">
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-sm text-white truncate" title="<?= $esc($p['original_name']) ?>">
                                <?= $esc($p['original_name']) ?>
                            </h3>
                            <div class="flex flex-wrap items-center gap-1.5 mt-2 text-[11px] font-mono text-slate-400">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 uppercase"><?= $esc($p['file_format']) ?></span>
                                <span class="px-2 py-0.5 rounded bg-slate-800"><?= (int) $p['width'] ?>×<?= (int) $p['height'] ?></span>
                                <span class="px-2 py-0.5 rounded bg-slate-800"><?= $esc((string) $p['file_size_kb']) ?> KB</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5">
                                Ngày tạo: <?= $esc(date('d/m/Y H:i', strtotime((string) $p['created_at']))) ?>
                            </p>
                        </div>

                        <div class="grid grid-cols-3 gap-1.5 pt-2 border-t border-slate-800 text-xs font-medium">
                            <a href="<?= $esc(($baseUrl ?? '') . '/?project_id=' . (int) $p['id']) ?>"
                               class="py-1.5 px-2 rounded-lg bg-[#FF5A1F]/15 hover:bg-[#FF5A1F]/25 text-[#FF5A1F] text-center transition">
                                Sửa tiếp
                            </a>
                            <a href="<?= $esc($imgUrl) ?>" download
                               class="py-1.5 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-center transition">
                                Tải về
                            </a>
                            <button type="button" data-id="<?= (int) $p['id'] ?>"
                                    class="btn-delete-project py-1.5 px-2 rounded-lg bg-rose-950/60 hover:bg-rose-900/80 text-rose-300 text-center transition">
                                Xóa
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<script>
document.querySelectorAll('.btn-delete-project').forEach((btn) => {
    btn.addEventListener('click', async () => {
        if (!confirm('Bạn chắc chắn muốn xóa vĩnh viễn ảnh này khỏi kho lưu trữ?')) return;
        const id = btn.dataset.id;
        const formData = new FormData();
        formData.append('id', id);
        formData.append('csrf_token', window.FPOLY_CSRF_TOKEN || '');

        const res = await fetch(`${window.FPOLY_BASE_URL || ''}/api/history/delete`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            btn.closest('.project-card')?.remove();
        } else {
            alert(data.message || 'Không thể xóa dự án');
        }
    });
});
</script>

<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
