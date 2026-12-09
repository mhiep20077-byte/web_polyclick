<?php
declare(strict_types=1);

require_once APP_PATH . '/Services/ImageProcessor.php';
require_once APP_PATH . '/Services/SimpleZipWriter.php';

class BatchController extends Controller
{
    public function index(): void
    {
        $this->view('batch/index', [
            'zipAvailable' => true,
            'zipEngine'    => class_exists('ZipArchive') ? 'ZipArchive (Native)' : 'Pure-PHP PKZIP Fallback',
        ]);
    }

    /**
     * API: Xử lý hàng loạt tối đa 20 ảnh, resize, nén WebP/JPG, gắn watermark & đóng gói ZIP.
     */
    public function process(): void
    {
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
        }

        if (empty($_FILES['images']['name']) || !is_array($_FILES['images']['name'])) {
            $this->json(['success' => false, 'message' => 'Vui lòng chọn ít nhất 1 ảnh để xử lý.'], 400);
        }

        $fileCount = count($_FILES['images']['name']);
        if ($fileCount > 20) {
            $this->json(['success' => false, 'message' => 'Chỉ cho phép xử lý tối đa 20 ảnh mỗi lượt.'], 400);
        }

        $targetWidth = max(0, min(4000, (int) ($_POST['target_width'] ?? 1200)));
        $format = strtolower((string) ($_POST['format'] ?? 'webp'));
        if (!in_array($format, ['webp', 'jpg', 'png'], true)) {
            $format = 'webp';
        }
        $quality = max(10, min(100, (int) ($_POST['quality'] ?? 80)));

        $enableWatermark = !empty($_POST['enable_watermark']);
        $watermarkText = trim((string) ($_POST['watermark_text'] ?? 'Fpoly Click'));
        $watermarkPos = (string) ($_POST['watermark_position'] ?? 'bottom-right');
        $watermarkOpacity = max(10, min(100, (int) ($_POST['watermark_opacity'] ?? 70)));

        $zipFilename = 'FpolyClick_Batch_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.zip';
        $zipRelPath = 'public/uploads/processed/' . $zipFilename;
        $zipFullPath = UPLOAD_PROCESSED_DIR . '/' . $zipFilename;

        $useNativeZip = class_exists('ZipArchive');
        $zip = $useNativeZip ? new ZipArchive() : new SimpleZipWriter();
        if ($useNativeZip && $zip->open($zipFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->json(['success' => false, 'message' => 'Không thể khởi tạo tệp nén ZIP.'], 500);
        }

        $stats = [];
        $tempFiles = [];
        $usedNames = [];

        try {
            for ($i = 0; $i < $fileCount; $i++) {
                $singleFile = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];

                if ($singleFile['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $uploadInfo = ImageProcessor::handleUpload($singleFile, 'batch_orig_');
                $origFull = ROOT_PATH . '/' . $uploadInfo['original_path'];
                $tempFiles[] = $origFull;

                $processor = (new ImageProcessor())->load($origFull);
                if ($targetWidth > 0) {
                    $processor->resizeToWidth($targetWidth);
                }

                if ($enableWatermark && $watermarkText !== '') {
                    $processor->addTextWatermark($watermarkText, 24, '#FFFFFF', $watermarkPos, $watermarkOpacity);
                }

                $outTempName = 'batch_out_' . date('Ymd_His') . "_{$i}_" . bin2hex(random_bytes(3)) . '.' . $format;
                $outTempFull = UPLOAD_PROCESSED_DIR . '/' . $outTempName;
                $exportInfo = $processor->export($outTempFull, $format, $quality);
                $tempFiles[] = $outTempFull;

                $baseName = pathinfo($uploadInfo['original_name'], PATHINFO_FILENAME);
                $safeBase = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $baseName) ?: ('image_' . ($i + 1));
                $entryName = $safeBase . '.' . $format;
                if (isset($usedNames[$entryName])) {
                    $entryName = $safeBase . '_' . ($i + 1) . '.' . $format;
                }
                $usedNames[$entryName] = true;

                $zip->addFile($outTempFull, $entryName);

                $origKb = $uploadInfo['size_kb'];
                $newKb = $exportInfo['size_kb'];
                $reduction = $origKb > 0 ? round((($origKb - $newKb) / $origKb) * 100, 1) : 0.0;

                $stats[] = [
                    'name'          => $entryName,
                    'original_kb'   => $origKb,
                    'compressed_kb' => $newKb,
                    'reduction_pct' => $reduction,
                    'dimensions'    => $exportInfo['width'] . 'x' . $exportInfo['height'],
                ];
            }

            if ($useNativeZip) {
                $zip->close();
            } else {
                $zip->save($zipFullPath);
            }

            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }

            if (count($stats) === 0 || !is_file($zipFullPath)) {
                @unlink($zipFullPath);
                $this->json(['success' => false, 'message' => 'Không có ảnh hợp lệ nào được xử lý.'], 400);
            }

            $this->json([
                'success'      => true,
                'zip_url'      => $this->url($zipRelPath),
                'zip_filename' => $zipFilename,
                'zip_size_kb'  => round(filesize($zipFullPath) / 1024, 2),
                'count'        => count($stats),
                'stats'        => $stats,
            ]);
        } catch (Throwable $e) {
            if ($useNativeZip && $zip instanceof ZipArchive) {
                @$zip->close();
            }
            if (is_file($zipFullPath)) {
                @unlink($zipFullPath);
            }
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}
