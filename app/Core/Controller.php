<?php
declare(strict_types=1);

class Controller
{
    /**
     * Render file view trong thư mục views/ kèm dữ liệu.
     */
    protected function view(string $viewName, array $data = []): void
    {
        $viewFile = VIEWS_PATH . '/' . ltrim($viewName, '/') . '.php';
        if (!is_file($viewFile)) {
            http_response_code(404);
            echo 'View not found.';
            return;
        }

        $data['csrfToken'] = $this->csrfToken();
        $data['currentUser'] = $this->currentUser();
        $data['baseUrl'] = BASE_URL;

        extract($data, EXTR_SKIP);
        require $viewFile;
    }

    /**
     * Trả về phản hồi JSON chuẩn cho Fetch API / AJAX.
     */
    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Điều hướng URL nội bộ.
     */
    protected function redirect(string $path): void
    {
        $target = $this->url($path);
        header("Location: {$target}");
        exit;
    }

    /**
     * Tạo đường dẫn đầy đủ theo BASE_URL.
     */
    protected function url(string $path = ''): string
    {
        $clean = '/' . ltrim($path, '/');
        return BASE_URL . ($clean === '/' ? '/' : $clean);
    }

    /**
     * Lấy hoặc khởi tạo CSRF token trong Session.
     */
    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Xác thực CSRF token từ form POST hoặc header X-CSRF-TOKEN.
     */
    protected function verifyCsrf(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $requestToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        return is_string($sessionToken)
            && is_string($requestToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $requestToken);
    }

    /**
     * Trả về thông tin user đang đăng nhập hoặc null.
     */
    protected function currentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Bắt buộc đăng nhập; tự động trả JSON 401 cho API hoặc redirect về /login cho trang web.
     */
    protected function requireAuth(bool $isApi = false): array
    {
        $user = $this->currentUser();
        if ($user === null) {
            if ($isApi) {
                $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập để sử dụng tính năng này.'], 401);
            }
            $this->redirect('/login');
        }
        return $user;
    }
}
