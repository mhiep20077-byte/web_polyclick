<?php
declare(strict_types=1);

/**
 * File mẫu cấu hình cho Production (cPanel Hosting / XAMPP / Laragon).
 * Sao chép thành config/config.php hoặc tạo file .env ở thư mục gốc.
 */
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_ORIGINALS_DIR', PUBLIC_PATH . '/uploads/originals');
define('UPLOAD_PROCESSED_DIR', PUBLIC_PATH . '/uploads/processed');
define('FONTS_DIR', PUBLIC_PATH . '/fonts');

define('MAX_UPLOAD_BYTES', 15 * 1024 * 1024); // 15MB
define('TEMP_FILE_TTL_SECONDS', 24 * 3600);  // 24 giờ

// Tự động nhận diện Base URL
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseUrl = rtrim($scriptDir, '/');
define('BASE_URL', $baseUrl === '' ? '' : $baseUrl);

// Thông tin kết nối MySQL (Điền thông tin cPanel Hosting của bạn)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'fpoly_click');
define('DB_USER', 'root');
define('DB_PASS', '');

// API Key AI Xóa phông nền (để trống để chạy chế độ AI Demo Local GD)
define('AI_PROVIDER', 'removebg');
define('REMOVE_BG_API_KEY', '');
