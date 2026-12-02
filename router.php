<?php
// Router dành riêng cho PHP built-in server khi chạy local (php -S 127.0.0.1:8000 router.php)
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . rawurldecode($path);

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
