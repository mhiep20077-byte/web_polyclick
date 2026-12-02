<?php
declare(strict_types=1);

require_once APP_PATH . '/Models/ImageProject.php';

class HistoryController extends Controller
{
    private ImageProject $projectModel;

    public function __construct()
    {
        $this->projectModel = new ImageProject();
    }

    public function index(): void
    {
        $user = $this->requireAuth(false);
        $projects = $this->projectModel->findByUser((int) $user['id']);

        $this->view('history/index', [
            'projects' => $projects,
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

        $project = $this->projectModel->findByIdForUser($projectId, (int) $user['id']);
        if (!$project) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy dự án hoặc bạn không có quyền xóa.'], 404);
        }

        $this->deletePhysicalFile($project['processed_path']);
        // Chỉ xóa file gốc nếu không còn dự án nào khác dùng chung (an toàn cho saved_)
        if (str_contains($project['original_path'], 'saved_')) {
            $this->deletePhysicalFile($project['original_path']);
        }

        $this->projectModel->deleteByIdForUser($projectId, (int) $user['id']);

        $this->json(['success' => true, 'message' => 'Đã xóa dự án khỏi kho lưu trữ.']);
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
