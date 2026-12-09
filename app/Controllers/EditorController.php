<?php
declare(strict_types=1);

require_once APP_PATH . '/Services/ImageProcessor.php';
require_once APP_PATH . '/Services/AiService.php';
require_once APP_PATH . '/Models/ImageProject.php';

class EditorController extends Controller
{
    public function index(): void
    {
        $initialProject = null;
        $projectId = (int) ($_GET['project_id'] ?? 0);

        if ($projectId > 0 && $this->currentUser() !== null) {
            try {
                $projectModel = new ImageProject();
                $project = $projectModel->findByIdForUser($projectId, (int) $this->currentUser()['id']);
                if ($project !== null) {
                    $origFull = $this->resolveUploadPath((string) $project['original_path']);
                    if ($origFull !== null && is_file($origFull)) {
                        $origInfo = @getimagesize($origFull);
                        if ($origInfo !== false) {
                            $project['orig_width'] = (int) $origInfo[0];
                            $project['orig_height'] = (int) $origInfo[1];
                        }
                    }
                    $initialProject = $project;
                }
            } catch (PDOException $e) {
                $initialProject = null;
            }
        }

        $this->view('editor/index', [
            'initialProject' => $initialProject,
            'aiConfigured'   => (new AiService())->isConfigured(),
        ]);
    }

    /**
     * API: Upload ảnh gốc vào originals/ và tạo bản sao làm việc đầu tiên.
     */
    public function upload(): void
    {
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        if (empty($_FILES['image'])) {
            $this->json(['success' => false, 'message' => 'Không có tệp ảnh nào được gửi lên.'], 400);
        }

        try {
            $uploadInfo = ImageProcessor::handleUpload($_FILES['image'], 'orig_');
            $origFull = ROOT_PATH . '/' . $uploadInfo['original_path'];

            $workFilename = 'work_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $uploadInfo['format'];
            $workFull = UPLOAD_PROCESSED_DIR . '/' . $workFilename;
            copy($origFull, $workFull);

            $workRel = 'public/uploads/processed/' . $workFilename;

            $this->json([
                'success'        => true,
                'original_name'  => $uploadInfo['original_name'],
                'original_path'  => $uploadInfo['original_path'],
                'processed_path' => $workRel,
                'original_url'   => $this->url($uploadInfo['original_path']) . '?t=' . time(),
                'preview_url'    => $this->url($workRel) . '?t=' . time(),
                'width'          => $uploadInfo['width'],
                'height'         => $uploadInfo['height'],
                'size_kb'        => $uploadInfo['size_kb'],
                'format'         => $uploadInfo['format'],
            ]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * API: Áp dụng tất cả thông số biến đổi, bộ lọc, watermark & xuất ảnh xem trước.
     */
    public function process(): void
    {
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        $sourceRel = (string) ($_POST['source_path'] ?? '');
        $sourceFull = $this->resolveUploadPath($sourceRel);
        if ($sourceFull === null || !is_file($sourceFull)) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy ảnh nguồn để xử lý.'], 404);
        }

        $paramsRaw = (string) ($_POST['params'] ?? '{}');
        $params = json_decode($paramsRaw, true);
        if (!is_array($params)) {
            $params = [];
        }

        $format = strtolower((string) ($params['format'] ?? $_POST['format'] ?? 'jpg'));
        if (!in_array($format, ['jpg', 'png', 'webp'], true)) {
            $format = 'jpg';
        }
        $quality = (int) ($params['quality'] ?? $_POST['quality'] ?? 90);

        try {
            $processor = (new ImageProcessor())->load($sourceFull);
            $processor->applyParams($params);

            // Nếu người dùng tải lên logo watermark PNG
            if (!empty($_FILES['logo_watermark']['tmp_name']) && is_uploaded_file($_FILES['logo_watermark']['tmp_name'])) {
                $logoInfo = ImageProcessor::handleUpload($_FILES['logo_watermark'], 'logo_');
                $logoFull = ROOT_PATH . '/' . $logoInfo['original_path'];
                $processor->addLogoWatermark(
                    $logoFull,
                    (int) ($params['logo_scale'] ?? 20),
                    (string) ($params['logo_position'] ?? 'bottom-right'),
                    (int) ($params['logo_opacity'] ?? 80)
                );
            }

            $outFilename = 'work_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $format;
            $outFull = UPLOAD_PROCESSED_DIR . '/' . $outFilename;
            $result = $processor->export($outFull, $format, $quality);

            $outRel = 'public/uploads/processed/' . $outFilename;

            $this->json([
                'success'        => true,
                'processed_path' => $outRel,
                'preview_url'    => $this->url($outRel) . '?t=' . time(),
                'width'          => $result['width'],
                'height'         => $result['height'],
                'size_kb'        => $result['size_kb'],
                'format'         => $result['format'],
            ]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * API: Gọi AI (Remove.bg qua PHP cURL) xóa phông nền ảnh.
     */
    public function removeBackground(): void
    {
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        $sourceRel = (string) ($_POST['source_path'] ?? '');
        $sourceFull = $this->resolveUploadPath($sourceRel);
        if ($sourceFull === null || !is_file($sourceFull)) {
            $this->json(['success' => false, 'message' => 'Vui lòng tải ảnh lên trước khi xóa phông nền.'], 400);
        }

        try {
            $ai = new AiService();
            $res = $ai->removeBackground($sourceFull);

            $this->json([
                'success'        => true,
                'processed_path' => $res['relative_path'],
                'preview_url'    => $this->url($res['relative_path']) . '?t=' . time(),
                'width'          => $res['width'],
                'height'         => $res['height'],
                'size_kb'        => $res['size_kb'],
                'format'         => 'png',
                'mode'           => $res['mode'],
                'notice'         => $res['notice'],
            ]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * API: Lưu dự án vào kho cá nhân (MySQL image_projects).
     */
    public function saveProject(): void
    {
        $user = $this->requireAuth(true);
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        $origRel = (string) ($_POST['original_path'] ?? '');
        $procRel = (string) ($_POST['processed_path'] ?? '');
        $origFull = $this->resolveUploadPath($origRel);
        $procFull = $this->resolveUploadPath($procRel);

        if ($origFull === null || $procFull === null || !is_file($origFull) || !is_file($procFull)) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy tệp ảnh để lưu dự án.'], 400);
        }

        $format = strtolower((string) ($_POST['file_format'] ?? 'jpg'));
        if (!in_array($format, ['jpg', 'png', 'webp'], true)) {
            $format = 'jpg';
        }

        // Sao chép sang file có tiền tố saved_ để không bị dọn dẹp tự động sau 24h
        $origExt = pathinfo($origFull, PATHINFO_EXTENSION) ?: 'jpg';
        $savedOrigName = 'saved_orig_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $origExt;
        $savedProcName = 'saved_proc_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $format;

        copy($origFull, UPLOAD_ORIGINALS_DIR . '/' . $savedOrigName);
        copy($procFull, UPLOAD_PROCESSED_DIR . '/' . $savedProcName);

        $savedProcFull = UPLOAD_PROCESSED_DIR . '/' . $savedProcName;
        $info = @getimagesize($savedProcFull);

        $projectModel = new ImageProject();
        $id = $projectModel->create([
            'user_id'          => (int) $user['id'],
            'original_name'    => substr(trim((string) ($_POST['original_name'] ?? 'fpoly_click_image')), 0, 250),
            'original_path'    => 'public/uploads/originals/' . $savedOrigName,
            'processed_path'   => 'public/uploads/processed/' . $savedProcName,
            'file_format'      => $format,
            'file_size_kb'     => round(filesize($savedProcFull) / 1024, 2),
            'width'            => $info ? (int) $info[0] : (int) ($_POST['width'] ?? 0),
            'height'           => $info ? (int) $info[1] : (int) ($_POST['height'] ?? 0),
            'edit_params_json' => (string) ($_POST['edit_params_json'] ?? '{}'),
        ]);

        $this->json([
            'success'    => true,
            'project_id' => $id,
            'message'    => 'Đã lưu ảnh vào "Dự án của tôi" thành công!',
        ]);
    }

    /**
     * Chống path traversal: chỉ cho phép đường dẫn nằm trong public/uploads/.
     */
    private function resolveUploadPath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        if (!str_starts_with($clean, 'public/uploads/')) {
            return null;
        }
        return ROOT_PATH . '/' . $clean;
    }
}
