<?php
declare(strict_types=1);

require_once APP_PATH . '/Models/ImageProject.php';

class HistoryController extends Controller
{
    private ?ImageProject $projectModel = null;

    private function projectModel(): ImageProject
    {
        if ($this->projectModel === null) {
            $this->projectModel = new ImageProject();
        }
        return $this->projectModel;
    }

    public function index(): void
    {
        $user = $this->requireAuth(false);
        $projects = [];
        $dbError = null;

        try {
            $projects = $this->projectModel()->findByUser((int) $user['id']);
        } catch (PDOException $e) {
            $dbError = 'Không thể tải danh sách dự án do lỗi kết nối cơ sở dữ liệu.';
        }

        $this->view('history/index', [
            'projects' => $projects,
            'dbError'  => $dbError,
        ]);
    }

    public function delete(): void
    {
        $user = $this->requireAuth(true);
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'Token bảo mật CSRF không hợp lệ.'], 403);
        }

        $projectId = (int) ($_POST['id'] ?? 0);
        if ($projectId <= 0) {
            $this->json(['success' => false, 'message' => 'ID dự án không hợp lệ.'], 400);
        }

        try {
            $project = $this->projectModel()->findByIdForUser($projectId, (int) $user['id']);
            if (!$project) {
                $this->json(['success' => false, 'message' => 'Không tìm thấy dự án hoặc bạn không có quyền xóa.'], 404);
            }

            $this->deletePhysicalFile($project['processed_path']);
            if (str_contains($project['original_path'], 'saved_')) {
                $this->deletePhysicalFile($project['original_path']);
            }

            $this->projectModel()->deleteByIdForUser($projectId, (int) $user['id']);

            $this->json(['success' => true, 'message' => 'Đã xóa dự án khỏi kho lưu trữ.']);
        } catch (PDOException $e) {
            $this->json(['success' => false, 'message' => 'Lỗi cơ sở dữ liệu khi xóa dự án.'], 500);
        }
    }

    private function deletePhysicalFile(string $relativePath): void
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        if (!str_starts_with($clean, 'public/uploads/')) {
            return;
        }
        $fullPath = ROOT_PATH . '/' . $clean;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
