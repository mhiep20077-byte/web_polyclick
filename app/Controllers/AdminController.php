<?php
declare(strict_types=1);

require_once APP_PATH . '/Models/User.php';
require_once APP_PATH . '/Services/ImageProcessor.php';

class AdminController extends Controller
{
    private function requireAdmin(bool $isApi = false): array
    {
        $user = $this->requireAuth($isApi);
        if (($user['role'] ?? 'user') !== 'admin') {
            if ($isApi) {
                $this->json(['success' => false, 'message' => 'Bạn không có quyền quản trị viên.'], 403);
            }
            http_response_code(403);
            $this->redirect('/');
        }
        return $user;
    }

    public function dashboard(): void
    {
        $admin = $this->requireAdmin(false);
        $db = Database::getConnection();

        $totalUsers = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $totalProjects = (int) $db->query('SELECT COUNT(*) FROM image_projects')->fetchColumn();

        $topFormatRow = $db->query(
            'SELECT file_format, COUNT(*) AS cnt FROM image_projects GROUP BY file_format ORDER BY cnt DESC LIMIT 1'
        )->fetch();
        $topFormat = $topFormatRow ? strtoupper((string) $topFormatRow['file_format']) : 'Chưa có';

        $storageMb = round(($this->dirSizeBytes(UPLOAD_ORIGINALS_DIR) + $this->dirSizeBytes(UPLOAD_PROCESSED_DIR)) / (1024 * 1024), 2);
        $users = (new User())->getAll();

        $this->view('admin/dashboard', [
            'adminUser'     => $admin,
            'totalUsers'    => $totalUsers,
            'totalProjects' => $totalProjects,
            'storageMb'     => $storageMb,
            'topFormat'     => $topFormat,
            'users'         => $users,
        ]);
    }

    public function toggleUserStatus(): void
    {
        $admin = $this->requireAdmin(true);
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        $targetId = (int) ($_POST['user_id'] ?? 0);
        if ($targetId <= 0 || $targetId === (int) $admin['id']) {
            $this->json(['success' => false, 'message' => 'Không thể tự khóa tài khoản đang đăng nhập.'], 400);
        }

        $userModel = new User();
        $target = $userModel->findById($targetId);
        if (!$target) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy người dùng.'], 404);
        }

        $nextStatus = ($target['status'] ?? 'active') === 'active' ? 'locked' : 'active';
        $userModel->updateStatus($targetId, $nextStatus);

        $this->json(['success' => true, 'status' => $nextStatus]);
    }

    public function toggleUserRole(): void
    {
        $admin = $this->requireAdmin(true);
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        $targetId = (int) ($_POST['user_id'] ?? 0);
        if ($targetId <= 0 || $targetId === (int) $admin['id']) {
            $this->json(['success' => false, 'message' => 'Không thể tự thay đổi quyền của chính mình.'], 400);
        }

        $userModel = new User();
        $target = $userModel->findById($targetId);
        if (!$target) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy người dùng.'], 404);
        }

        $nextRole = ($target['role'] ?? 'user') === 'admin' ? 'user' : 'admin';
        $userModel->updateRole($targetId, $nextRole);

        $this->json(['success' => true, 'role' => $nextRole]);
    }

    public function cleanupStorage(): void
    {
        $this->requireAdmin(true);
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        $result = ImageProcessor::cleanupExpiredFiles();
        $this->json([
            'success'  => true,
            'deleted'  => $result['deleted'],
            'freed_kb' => $result['freed_kb'],
            'message'  => "Đã xóa {$result['deleted']} file tạm (> 24h), giải phóng {$result['freed_kb']} KB.",
        ]);
    }

    private function dirSizeBytes(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $total = 0;
        $files = glob($dir . '/*');
        if ($files === false) {
            return 0;
        }
        foreach ($files as $f) {
            if (is_file($f)) {
                $total += (int) (@filesize($f) ?: 0);
            }
        }
        return $total;
    }
}
