<?php
$pageTitle = '500 Lỗi máy chủ — Fpoly Click';
$activeNav = '';
require VIEWS_PATH . '/layouts/header.php';
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>

<main class="flex-1 flex items-center justify-center px-4 py-16">
    <div class="text-center max-w-md space-y-4">
        <p class="text-7xl font-extrabold text-rose-500">500</p>
        <h1 class="text-2xl font-bold text-white">Đã xảy ra sự cố máy chủ</h1>
        <p class="text-sm text-slate-400">Hệ thống đang gặp trục trặc tạm thời. Vui lòng thử lại sau hoặc kiểm tra cấu hình kết nối.</p>
        <a href="<?= $esc(($baseUrl ?? '') . '/') ?>" class="inline-flex px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-semibold border border-slate-700 transition">
            Quay về Trang chủ
        </a>
    </div>
</main>

<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
