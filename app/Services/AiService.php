<?php
declare(strict_types=1);

class AiService
{
    private string $apiKey;

    public function __construct(?string $apiKey = null)
    {
        $this->apiKey = $apiKey ?? REMOVE_BG_API_KEY;
    }

    public function isConfigured(): bool
    {
        return trim($this->apiKey) !== '';
    }

    /**
     * Gọi Remove.bg API bằng PHP cURL hoặc tự động chuyển sang AI Demo (Local GD) nếu chưa có API key.
     *
     * @return array{path:string, relative_path:string, size_kb:float, width:int, height:int, mode:string, notice:string}
     */
    public function removeBackground(string $sourceImagePath): array
    {
        if (!is_file($sourceImagePath)) {
            throw new RuntimeException('Không tìm thấy tệp ảnh nguồn để tách nền.');
        }

        if (!$this->isConfigured()) {
            return $this->removeBackgroundDemoLocalGd($sourceImagePath);
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('Máy chủ PHP chưa bật extension cURL (extension=curl).');
        }

        $ch = curl_init('https://api.remove.bg/v1.0/removebg');
        if ($ch === false) {
            throw new RuntimeException('Không thể khởi tạo kết nối cURL.');
        }

        $postFields = [
            'image_file' => new CURLFile($sourceImagePath),
            'size'       => 'auto',
            'format'     => 'png',
        ];

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_HTTPHEADER     => [
                'X-Api-Key: ' . $this->apiKey,
            ],
        ]);

        $responseBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false || $curlError !== '') {
            throw new RuntimeException('Lỗi kết nối tới Remove.bg API: ' . $curlError);
        }

        if ($httpCode !== 200) {
            $decoded = json_decode($responseBody, true);
            $apiMsg = $decoded['errors'][0]['title'] ?? ('HTTP ' . $httpCode);
            throw new RuntimeException('Remove.bg API từ chối xử lý: ' . $apiMsg);
        }

        $filename = 'work_nobg_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.png';
        $outputPath = UPLOAD_PROCESSED_DIR . '/' . $filename;

        if (file_put_contents($outputPath, $responseBody) === false) {
            throw new RuntimeException('Không thể lưu ảnh PNG đã tách nền.');
        }

        $info = @getimagesize($outputPath);

        return [
            'path'          => $outputPath,
            'relative_path' => 'public/uploads/processed/' . $filename,
            'size_kb'       => round(filesize($outputPath) / 1024, 2),
            'width'         => $info ? (int) $info[0] : 0,
            'height'        => $info ? (int) $info[1] : 0,
            'mode'          => 'api',
            'notice'        => 'Đã tách nền bằng Remove.bg API.',
        ];
    }

    /**
     * Chế độ AI Demo (Local GD): Tách nền đơn sắc/nền sáng bằng thuật toán Flood-fill từ 4 góc ảnh.
     */
    private function removeBackgroundDemoLocalGd(string $sourceImagePath): array
    {
        $info = @getimagesize($sourceImagePath);
        if ($info === false) {
            throw new RuntimeException('Tệp ảnh nguồn không hợp lệ.');
        }

        $src = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($sourceImagePath),
            'image/png'  => @imagecreatefrompng($sourceImagePath),
            'image/webp' => @imagecreatefromwebp($sourceImagePath),
            default      => false,
        };

        if (!$src instanceof GdImage) {
            throw new RuntimeException('Không thể giải mã ảnh cho chế độ AI Demo.');
        }

        $w = imagesx($src);
        $h = imagesy($src);

        // Chuyển sang canvas truecolor có kênh alpha
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopy($out, $src, 0, 0, 0, 0, $w, $h);
        imagedestroy($src);

        // Lấy mẫu màu nền từ góc trên-trái
        $corner = imagecolorat($out, 0, 0);
        $bgR = ($corner >> 16) & 0xFF;
        $bgG = ($corner >> 8) & 0xFF;
        $bgB = $corner & 0xFF;

        $tolerance = 48; // Ngưỡng sai số màu RGB
        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);

        // Flood-fill BFS từ 4 góc để chỉ xóa nền liên thông bên ngoài, giữ nguyên chi tiết bên trong chủ thể
        $visited = array_fill(0, $w * $h, false);
        $queue = new SplQueue();

        foreach ([[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]] as [$sx, $sy]) {
            $idx = $sy * $w + $sx;
            if (!$visited[$idx]) {
                $visited[$idx] = true;
                $queue->enqueue([$sx, $sy]);
            }
        }

        while (!$queue->isEmpty()) {
            [$x, $y] = $queue->dequeue();
            $rgb = imagecolorat($out, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            $dist = sqrt(($r - $bgR) ** 2 + ($g - $bgG) ** 2 + ($b - $bgB) ** 2);
            if ($dist <= $tolerance) {
                imagesetpixel($out, $x, $y, $transparent);

                foreach ([[$x + 1, $y], [$x - 1, $y], [$x, $y + 1], [$x, $y - 1]] as [$nx, $ny]) {
                    if ($nx >= 0 && $nx < $w && $ny >= 0 && $ny < $h) {
                        $nIdx = $ny * $w + $nx;
                        if (!$visited[$nIdx]) {
                            $visited[$nIdx] = true;
                            $queue->enqueue([$nx, $ny]);
                        }
                    }
                }
            }
        }

        $filename = 'work_nobg_demo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.png';
        $outputPath = UPLOAD_PROCESSED_DIR . '/' . $filename;
        imagepng($out, $outputPath, 6);
        imagedestroy($out);

        return [
            'path'          => $outputPath,
            'relative_path' => 'public/uploads/processed/' . $filename,
            'size_kb'       => round(filesize($outputPath) / 1024, 2),
            'width'         => $w,
            'height'        => $h,
            'mode'          => 'demo',
            'notice'        => 'Đang chạy chế độ AI Demo (Local GD)',
        ];
    }
}
