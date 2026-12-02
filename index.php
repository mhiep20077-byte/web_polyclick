<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once APP_PATH . '/Core/Controller.php';

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$route = rawurldecode($requestUri);

if (BASE_URL !== '' && str_starts_with($route, BASE_URL)) {
    $route = substr($route, strlen(BASE_URL));
}
$route = '/' . trim($route, '/');
if ($route === '/index.php') {
    $route = '/';
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$routes = [
    'GET' => [
        '/'                => ['EditorController', 'index'],
        '/editor'          => ['EditorController', 'index'],
        '/batch'           => ['BatchController', 'index'],
        '/history'         => ['HistoryController', 'index'],
        '/admin'           => ['AdminController', 'dashboard'],
        '/login'           => ['AuthController', 'showLogin'],
        '/register'        => ['AuthController', 'showRegister'],
        '/change-password' => ['AuthController', 'showChangePassword'],
        '/logout'          => ['AuthController', 'logout'],
    ],
    'POST' => [
        '/login'                  => ['AuthController', 'login'],
        '/register'               => ['AuthController', 'register'],
        '/change-password'        => ['AuthController', 'changePassword'],
        '/api/editor/upload'      => ['EditorController', 'upload'],
        '/api/editor/process'     => ['EditorController', 'process'],
        '/api/editor/remove-bg'   => ['EditorController', 'removeBackground'],
        '/api/editor/save'        => ['EditorController', 'saveProject'],
        '/api/batch/process'      => ['BatchController', 'process'],
        '/api/history/delete'     => ['HistoryController', 'delete'],
        '/api/admin/cleanup'      => ['AdminController', 'cleanupStorage'],
        '/api/admin/user-status'  => ['AdminController', 'toggleUserStatus'],
        '/api/admin/user-role'    => ['AdminController', 'toggleUserRole'],
    ],
];

try {
    if (isset($routes[$method][$route])) {
        [$controllerName, $action] = $routes[$method][$route];
        $controllerFile = APP_PATH . '/Controllers/' . $controllerName . '.php';

        if (is_file($controllerFile)) {
            require_once $controllerFile;
            $controller = new $controllerName();
            $controller->$action();
            exit;
        }
    }

    http_response_code(404);
    $baseUrl = BASE_URL;
    $csrfToken = $_SESSION['csrf_token'] ?? '';
    $currentUser = $_SESSION['user'] ?? null;
    require VIEWS_PATH . '/errors/404.php';
} catch (Throwable $e) {
    error_log('[Fpoly Click] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (str_starts_with($route, '/api/')) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Đã xảy ra lỗi máy chủ nội bộ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(500);
    $baseUrl = BASE_URL;
    $csrfToken = $_SESSION['csrf_token'] ?? '';
    $currentUser = $_SESSION['user'] ?? null;
    require VIEWS_PATH . '/errors/500.php';
}
