<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_ORIGINALS_DIR', PUBLIC_PATH . '/uploads/originals');
define('UPLOAD_PROCESSED_DIR', PUBLIC_PATH . '/uploads/processed');
define('FONTS_DIR', PUBLIC_PATH . '/fonts');

define('MAX_UPLOAD_BYTES', 15 * 1024 * 1024); // 15MB
define('TEMP_FILE_TTL_SECONDS', 24 * 3600);  // 24 giờ

// Tự động nhận diện Base URL (hỗ trợ cả root domain cPanel và subfolder XAMPP/Laragon)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseUrl = rtrim($scriptDir, '/');
define('BASE_URL', $baseUrl === '' ? '' : $baseUrl);

/**
 * Nạp biến môi trường từ file .env (nếu tồn tại)
 */
function loadEnv(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        $val = trim($val, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
}

loadEnv(ROOT_PATH . '/.env');

function envValue(string $key, string $default = ''): string
{
    $val = $_ENV[$key] ?? getenv($key);
    return ($val === false || $val === null || $val === '') ? $default : (string) $val;
}

define('DB_HOST', envValue('DB_HOST', '127.0.0.1'));
define('DB_PORT', envValue('DB_PORT', '3306'));
define('DB_NAME', envValue('DB_NAME', 'fpoly_click'));
define('DB_USER', envValue('DB_USER', 'root'));
define('DB_PASS', envValue('DB_PASS', ''));

define('AI_PROVIDER', envValue('AI_PROVIDER', 'removebg'));
define('REMOVE_BG_API_KEY', envValue('REMOVE_BG_API_KEY', ''));

// Đảm bảo thư mục upload tồn tại
foreach ([UPLOAD_ORIGINALS_DIR, UPLOAD_PROCESSED_DIR, FONTS_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}
