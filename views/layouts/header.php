<?php
$pageTitle = $pageTitle ?? 'Fpoly Click — Studio Xử Lý Ảnh Trực Tuyến';
$pageDescription = $pageDescription ?? 'Fpoly Click: Studio chỉnh sửa ảnh trực tuyến, đóng dấu bản quyền, xử lý hàng loạt ZIP và AI xóa phông nền nhanh chóng bằng PHP GD.';
$activeNav = $activeNav ?? 'editor';
$currentPath = $baseUrl ?? '';
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$canonicalUrl = $scheme . '://' . $host . $currentPath . '/';
?>
<!DOCTYPE html>
<html lang="vi" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $esc($csrfToken ?? '') ?>">
    <title><?= $esc($pageTitle) ?></title>
    <meta name="description" content="<?= $esc($pageDescription) ?>">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= $esc($canonicalUrl) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= $esc($currentPath . '/public/favicon.svg') ?>">

    <!-- Open Graph (Facebook / Zalo / LinkedIn Preview) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= $esc($pageTitle) ?>">
    <meta property="og:description" content="<?= $esc($pageDescription) ?>">
    <meta property="og:url" content="<?= $esc($canonicalUrl) ?>">
    <meta property="og:site_name" content="Fpoly Click">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $esc($pageTitle) ?>">
    <meta name="twitter:description" content="<?= $esc($pageDescription) ?>">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            500: '#FF5A1F',
                            600: '#E04812',
                        },
                        surface: {
                            950: '#0B1120',
                            900: '#0F172A',
                            800: '#1E293B',
                            700: '#334155',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?= $esc($currentPath . '/public/css/style.css') ?>">
</head>
<body class="bg-[#0F172A] text-slate-100 min-h-screen flex flex-col antialiased selection:bg-[#FF5A1F] selection:text-white">
<header class="bg-[#0B1120]/90 backdrop-blur border-b border-slate-800 sticky top-0 z-40">
    <div class="max-w-[1600px] mx-auto px-4 h-14 flex items-center justify-between gap-4">
        <div class="flex items-center gap-6">
            <a href="<?= $esc($currentPath . '/') ?>" class="flex items-center gap-2.5 font-bold text-lg tracking-tight">
                <span class="w-8 h-8 rounded-lg bg-[#FF5A1F] flex items-center justify-center text-white shadow-lg shadow-[#FF5A1F]/25">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
                <span>Fpoly <span class="text-[#FF5A1F]">Click</span></span>
            </a>

            <nav class="hidden md:flex items-center gap-1 text-sm font-medium">
                <a href="<?= $esc($currentPath . '/') ?>"
                   class="px-3 py-1.5 rounded-lg transition <?= $activeNav === 'editor' ? 'bg-[#FF5A1F]/15 text-[#FF5A1F]' : 'text-slate-300 hover:text-white hover:bg-slate-800' ?>">
                    Studio Chỉnh Ảnh
                </a>
                <a href="<?= $esc($currentPath . '/batch') ?>"
                   class="px-3 py-1.5 rounded-lg transition <?= $activeNav === 'batch' ? 'bg-[#FF5A1F]/15 text-[#FF5A1F]' : 'text-slate-300 hover:text-white hover:bg-slate-800' ?>">
                    Xử Lý Hàng Loạt (ZIP)
                </a>
                <?php if (!empty($currentUser)): ?>
                    <a href="<?= $esc($currentPath . '/history') ?>"
                       class="px-3 py-1.5 rounded-lg transition <?= $activeNav === 'history' ? 'bg-[#FF5A1F]/15 text-[#FF5A1F]' : 'text-slate-300 hover:text-white hover:bg-slate-800' ?>">
                        Dự Án Của Tôi
                    </a>
                    <?php if (($currentUser['role'] ?? 'user') === 'admin'): ?>
                        <a href="<?= $esc($currentPath . '/admin') ?>"
                           class="px-3 py-1.5 rounded-lg transition <?= $activeNav === 'admin' ? 'bg-[#FF5A1F]/15 text-[#FF5A1F]' : 'text-amber-300 hover:text-white hover:bg-slate-800' ?>">
                            Quản Trị (Admin)
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
        </div>

        <div class="flex items-center gap-2.5 text-sm">
            <?php if (!empty($currentUser)): ?>
                <span class="hidden sm:inline text-slate-400">
                    Xin chào, <strong class="text-slate-100"><?= $esc($currentUser['full_name']) ?></strong>
                </span>
                <a href="<?= $esc($currentPath . '/change-password') ?>"
                   class="hidden sm:inline-block px-2.5 py-1.5 rounded-lg text-xs text-slate-300 hover:text-white hover:bg-slate-800 transition">
                    Đổi mật khẩu
                </a>
                <a href="<?= $esc($currentPath . '/history') ?>" class="md:hidden px-3 py-1.5 rounded-lg bg-slate-800 text-slate-200 hover:bg-slate-700">
                    Kho ảnh
                </a>
                <a href="<?= $esc($currentPath . '/logout') ?>"
                   class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                    Đăng xuất
                </a>
            <?php else: ?>
                <a href="<?= $esc($currentPath . '/login') ?>"
                   class="px-3 py-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                    Đăng nhập
                </a>
                <a href="<?= $esc($currentPath . '/register') ?>"
                   class="px-3.5 py-1.5 rounded-lg bg-[#FF5A1F] hover:bg-[#E04812] text-white font-medium transition shadow-sm">
                    Đăng ký
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
<script>
    window.FPOLY_BASE_URL = <?= json_encode($currentPath, JSON_UNESCAPED_SLASHES) ?>;
    window.FPOLY_CSRF_TOKEN = <?= json_encode($csrfToken ?? '', JSON_UNESCAPED_SLASHES) ?>;
    window.FPOLY_IS_LOGGED_IN = <?= !empty($currentUser) ? 'true' : 'false' ?>;
</script>
