<?php
$pageTitle = '404 Không tìm thấy trang — Fpoly Click';
$activeNav = '';
require VIEWS_PATH . '/layouts/header.php';
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>

<main class="flex-1 flex items-center justify-center px-4 py-16">
    <div class="text-center max-w-md space-y-4">
        <p class="text-7xl font-extrabold text-[#FF5A1F]">404</p>
        <h1 class="text-2xl font-bold text-white">Không tìm thấy trang</h1>
        <p class="text-sm text-slate-400">Đường dẫn bạn truy cập không tồn tại hoặc đã được di chuyển.</p>
        <a href="<?= $esc(($baseUrl ?? '') . '/') ?>" class="inline-flex px-5 py-2.5 rounded-xl bg-[#FF5A1F] hover:bg-[#E04812] text-white text-sm font-semibold transition">
            Quay về Studio
        </a>
    </div>
</main>

<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
