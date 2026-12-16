<?php
declare(strict_types=1);

class ImageProcessor
{
    private ?GdImage $image = null;
    private string $sourceFormat = 'jpg';

    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __destruct()
    {
        $this->destroy();
    }

    public function destroy(): void
    {
        if ($this->image instanceof GdImage) {
            imagedestroy($this->image);
            $this->image = null;
        }
    }

    /**
     * Dọn dẹp file tạm quá 24 giờ trong thư mục uploads.
     *
     * @return array{deleted:int, freed_kb:float}
     */
    public static function cleanupExpiredFiles(int $ttlSeconds = TEMP_FILE_TTL_SECONDS): array
    {
        $now = time();
        $targets = [UPLOAD_ORIGINALS_DIR, UPLOAD_PROCESSED_DIR];
        $deleted = 0;
        $freedBytes = 0;

        foreach ($targets as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $files = glob($dir . '/*');
            if ($files === false) {
                continue;
            }
            foreach ($files as $file) {
                if (!is_file($file)) {
                    continue;
                }
                $basename = basename($file);
                // Giữ lại file cấu hình, .gitkeep và file đã lưu vĩnh viễn vào kho người dùng (prefix saved_)
                if ($basename === '.gitkeep' || $basename === '.htaccess' || str_starts_with($basename, 'saved_')) {
                    continue;
                }
                if (($now - filemtime($file)) > $ttlSeconds) {
                    $size = (int) (@filesize($file) ?: 0);
                    if (@unlink($file)) {
                        $deleted++;
                        $freedBytes += $size;
                    }
                }
            }
        }

        return [
            'deleted'  => $deleted,
            'freed_kb' => round($freedBytes / 1024, 2),
        ];
    }

    /**
     * Kiểm tra MIME thực tế bằng finfo_file(), chống upload shell độc hại, lưu vào originals/.
     *
     * @return array{original_name:string, original_path:string, format:string, width:int, height:int, size_kb:float}
     */
    public static function handleUpload(array $file, string $prefix = 'orig_'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Lỗi tải tệp lên (mã lỗi: ' . ($file['error'] ?? -1) . ').');
        }

        $tmpName = $file['tmp_name'] ?? '';
        if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Dung lượng ảnh phải từ 1 byte đến tối đa 15MB.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpName) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!is_string($mime) || !isset(self::ALLOWED_MIMES[$mime])) {
            throw new RuntimeException('Chỉ hỗ trợ định dạng ảnh JPG, PNG hoặc WebP hợp lệ.');
        }

        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false) {
            throw new RuntimeException('Tệp không phải là hình ảnh hợp lệ.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $safeFilename = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destPath = UPLOAD_ORIGINALS_DIR . '/' . $safeFilename;

        if (!move_uploaded_file($tmpName, $destPath)) {
            throw new RuntimeException('Không thể lưu tệp vào máy chủ.');
        }

        // Auto Garbage Collection: xác suất 5% mỗi lần upload để không ảnh hưởng hiệu năng
        if (mt_rand(1, 100) <= 5) {
            self::cleanupExpiredFiles();
        }

        return [
            'original_name' => basename((string) ($file['name'] ?? $safeFilename)),
            'original_path' => 'public/uploads/originals/' . $safeFilename,
            'format'        => $ext,
            'width'         => (int) $imageInfo[0],
            'height'        => (int) $imageInfo[1],
            'size_kb'       => round(filesize($destPath) / 1024, 2),
        ];
    }

    /**
     * Nạp ảnh từ đường dẫn trên đĩa vào bộ nhớ GD.
     */
    public function load(string $filePath): self
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('Không tìm thấy tệp ảnh nguồn.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $filePath) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        $this->destroy();

        switch ($mime) {
            case 'image/jpeg':
                $img = @imagecreatefromjpeg($filePath);
                $this->sourceFormat = 'jpg';
                break;
            case 'image/png':
                $img = @imagecreatefrompng($filePath);
                $this->sourceFormat = 'png';
                break;
            case 'image/webp':
                $img = @imagecreatefromwebp($filePath);
                $this->sourceFormat = 'webp';
                break;
            default:
                throw new RuntimeException('Định dạng ảnh không được hỗ trợ.');
        }

        if (!$img instanceof GdImage) {
            throw new RuntimeException('Không thể giải mã dữ liệu ảnh.');
        }

        // Chuyển ảnh palette sang truecolor để giữ kênh Alpha mượt mà
        if (!imageistruecolor($img)) {
            $trueColor = $this->createTransparentCanvas(imagesx($img), imagesy($img));
            imagecopy($trueColor, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
            imagedestroy($img);
            $img = $trueColor;
        }

        imagealphablending($img, true);
        imagesavealpha($img, true);
        $this->image = $img;

        return $this;
    }

    public function getWidth(): int
    {
        return $this->image ? imagesx($this->image) : 0;
    }

    public function getHeight(): int
    {
        return $this->image ? imagesy($this->image) : 0;
    }

    /**
     * Cắt ảnh chính xác theo tọa độ từ giao diện.
     */
    public function crop(int $x, int $y, int $width, int $height): self
    {
        $this->ensureLoaded();

        $srcW = imagesx($this->image);
        $srcH = imagesy($this->image);

        $x = max(0, min($x, $srcW - 1));
        $y = max(0, min($y, $srcH - 1));
        $width = max(1, min($width, $srcW - $x));
        $height = max(1, min($height, $srcH - $y));

        $canvas = $this->createTransparentCanvas($width, $height);
        imagecopy($canvas, $this->image, 0, 0, $x, $y, $width, $height);
        imagedestroy($this->image);
        $this->image = $canvas;

        return $this;
    }

    /**
     * Xoay ảnh theo góc (độ), giữ nền trong suốt.
     */
    public function rotate(float $angle): self
    {
        $this->ensureLoaded();
        if (fmod($angle, 360.0) === 0.0) {
            return $this;
        }

        $transparent = imagecolorallocatealpha($this->image, 0, 0, 0, 127);
        // GD xoay ngược chiều kim đồng hồ nên đảo dấu để khớp trực quan
        $rotated = imagerotate($this->image, -$angle, $transparent);
        if ($rotated instanceof GdImage) {
            imagealphablending($rotated, true);
            imagesavealpha($rotated, true);
            imagedestroy($this->image);
            $this->image = $rotated;
        }

        return $this;
    }

    /**
     * Lật ảnh ngang / dọc / cả hai.
     */
    public function flip(string $mode): self
    {
        $this->ensureLoaded();

        $gdMode = match ($mode) {
            'horizontal' => IMG_FLIP_HORIZONTAL,
            'vertical'   => IMG_FLIP_VERTICAL,
            'both'       => IMG_FLIP_BOTH,
            default      => null,
        };

        if ($gdMode !== null) {
            imageflip($this->image, $gdMode);
        }

        return $this;
    }

    /**
     * Thay đổi kích thước giữ nguyên kênh trong suốt (Alpha channel cho PNG/WebP).
     */
    public function resize(int $newWidth, int $newHeight): self
    {
        $this->ensureLoaded();

        $srcW = imagesx($this->image);
        $srcH = imagesy($this->image);
        $newWidth = max(1, min($newWidth, 8000));
        $newHeight = max(1, min($newHeight, 8000));

        if ($newWidth === $srcW && $newHeight === $srcH) {
            return $this;
        }

        $canvas = $this->createTransparentCanvas($newWidth, $newHeight);
        imagecopyresampled($canvas, $this->image, 0, 0, 0, 0, $newWidth, $newHeight, $srcW, $srcH);
        imagedestroy($this->image);
        $this->image = $canvas;

        return $this;
    }

    /**
     * Thay đổi kích thước theo chiều rộng mục tiêu, giữ nguyên tỷ lệ khung hình.
     */
    public function resizeToWidth(int $targetWidth): self
    {
        $this->ensureLoaded();
        $srcW = imagesx($this->image);
        $srcH = imagesy($this->image);
        if ($targetWidth <= 0 || $srcW <= $targetWidth) {
            return $this;
        }

        $targetHeight = (int) round(($srcH * $targetWidth) / $srcW);
        return $this->resize($targetWidth, max(1, $targetHeight));
    }

    /**
     * Điều chỉnh độ sáng (-100 đến 100).
     */
    public function adjustBrightness(int $level): self
    {
        $this->ensureLoaded();
        $level = max(-100, min(100, $level));
        if ($level !== 0) {
            $gdLevel = (int) round(($level / 100) * 255);
            imagefilter($this->image, IMG_FILTER_BRIGHTNESS, $gdLevel);
        }
        return $this;
    }

    /**
     * Điều chỉnh độ tương phản (-100 đến 100).
     */
    public function adjustContrast(int $level): self
    {
        $this->ensureLoaded();
        $level = max(-100, min(100, $level));
        if ($level !== 0) {
            // Trong PHP GD, giá trị âm tăng contrast và dương giảm contrast
            imagefilter($this->image, IMG_FILTER_CONTRAST, -$level);
        }
        return $this;
    }

    /**
     * Làm mờ Gaussian rõ nét (0 đến 15) — hỗ trợ cả ảnh độ phân giải cao.
     */
    public function applyBlur(int $passes): self
    {
        $this->ensureLoaded();
        $passes = max(0, min(20, $passes));
        if ($passes === 0) {
            return $this;
        }

        $w = imagesx($this->image);
        $h = imagesy($this->image);

        // Với ảnh lớn, thu nhỏ nhẹ theo cường độ blur -> Gaussian Blur -> phóng lại để hiệu ứng mờ rõ & nhanh
        if ($passes >= 2 && max($w, $h) > 320) {
            $scale = max(0.18, 1.0 - ($passes * 0.045));
            $smallW = max(32, (int) round($w * $scale));
            $smallH = max(32, (int) round($h * $scale));

            $small = $this->createTransparentCanvas($smallW, $smallH);
            imagecopyresampled($small, $this->image, 0, 0, 0, 0, $smallW, $smallH, $w, $h);
            $blurLoops = min(18, $passes + 2);
            for ($i = 0; $i < $blurLoops; $i++) {
                imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
            }

            $restored = $this->createTransparentCanvas($w, $h);
            imagecopyresampled($restored, $small, 0, 0, 0, 0, $w, $h, $smallW, $smallH);
            imagedestroy($small);
            imagedestroy($this->image);
            $this->image = $restored;
            return $this;
        }

        $loops = $passes * 3;
        for ($i = 0; $i < $loops; $i++) {
            imagefilter($this->image, IMG_FILTER_GAUSSIAN_BLUR);
        }
        return $this;
    }

    /**
     * Tăng độ sắc nét (0 đến 10) bằng ma trận tích chập (convolution) an toàn không chia 0.
     */
    public function applySharpen(int $amount): self
    {
        $this->ensureLoaded();
        $amount = max(0, min(10, $amount));
        if ($amount === 0) {
            return $this;
        }

        // amount = 1 -> center = 18.9 (divisor 10.9, nhẹ); amount = 10 -> center = 9.0 (divisor 1.0, rất sắc nét)
        $center = 9.0 + (10 - $amount) * 1.1;
        $matrix = [
            [-1.0, -1.0, -1.0],
            [-1.0, $center, -1.0],
            [-1.0, -1.0, -1.0],
        ];
        $divisor = max(1.0, $center - 8.0);
        imageconvolution($this->image, $matrix, $divisor, 0);

        return $this;
    }

    /**
     * Áp dụng Preset màu sẵn: grayscale, sepia, invert, cool_blue, warm_vintage.
     */
    public function applyPreset(string $preset): self
    {
        $this->ensureLoaded();

        switch ($preset) {
            case 'grayscale':
                imagefilter($this->image, IMG_FILTER_GRAYSCALE);
                break;
            case 'sepia':
                imagefilter($this->image, IMG_FILTER_GRAYSCALE);
                imagefilter($this->image, IMG_FILTER_COLORIZE, 90, 55, 25);
                break;
            case 'invert':
                imagefilter($this->image, IMG_FILTER_NEGATE);
                break;
            case 'cool_blue':
                imagefilter($this->image, IMG_FILTER_COLORIZE, -15, 5, 40);
                break;
            case 'warm_vintage':
                imagefilter($this->image, IMG_FILTER_COLORIZE, 35, 15, -20);
                imagefilter($this->image, IMG_FILTER_CONTRAST, -10);
                break;
            case 'none':
            default:
                break;
        }

        return $this;
    }

    /**
     * Ghép nền màu mới cho ảnh PNG trong suốt (dùng sau khi AI xóa phông).
     */
    public function compositeBackground(string $colorHex): self
    {
        $this->ensureLoaded();
        [$r, $g, $b] = $this->parseHexColor($colorHex);

        $w = imagesx($this->image);
        $h = imagesy($this->image);
        $bg = imagecreatetruecolor($w, $h);
        $fill = imagecolorallocate($bg, $r, $g, $b);
        imagefill($bg, 0, 0, $fill);
        imagecopy($bg, $this->image, 0, 0, 0, 0, $w, $h);

        imagedestroy($this->image);
        $this->image = $bg;
        return $this;
    }

    /**
     * Đóng dấu chữ bản quyền (Text Watermark) hỗ trợ tiếng Việt & 5 vị trí + lặp chéo (tiled).
     */
    public function addTextWatermark(
        string $text,
        int $fontSize = 24,
        string $colorHex = '#FFFFFF',
        string $position = 'bottom-right',
        int $opacity = 70
    ): self {
        $this->ensureLoaded();
        $text = trim($text);
        if ($text === '') {
            return $this;
        }

        $imgW = imagesx($this->image);
        $imgH = imagesy($this->image);
        $fontSize = max(10, min(140, $fontSize));
        $opacity = max(5, min(100, $opacity));

        // GD alpha: 0 = đục hoàn toàn, 127 = trong suốt hoàn toàn
        $gdAlpha = (int) round(127 - ($opacity / 100) * 127);
        [$r, $g, $b] = $this->parseHexColor($colorHex);
        $textColor = imagecolorallocatealpha($this->image, $r, $g, $b, $gdAlpha);
        $shadowColor = imagecolorallocatealpha($this->image, 0, 0, 0, min(127, $gdAlpha + 35));

        $fontFile = $this->resolveFontPath();

        if ($fontFile !== null && function_exists('imagettftext')) {
            if ($position === 'tiled') {
                $angle = -30.0;
                $bbox = imagettfbbox($fontSize, $angle, $fontFile, $text);
                $boxW = max(100, abs($bbox[2] - $bbox[0]) + 90);
                $boxH = max(70, abs($bbox[7] - $bbox[1]) + 90);

                for ($y = -$imgH; $y < $imgH * 2; $y += $boxH) {
                    for ($x = -$imgW; $x < $imgW * 2; $x += $boxW) {
                        imagettftext($this->image, $fontSize, $angle, $x, $y, $textColor, $fontFile, $text);
                    }
                }
                return $this;
            }

            $bbox = imagettfbbox($fontSize, 0.0, $fontFile, $text);
            $textW = abs($bbox[2] - $bbox[0]);
            $textH = abs($bbox[7] - $bbox[1]);
            $margin = max(16, (int) round(min($imgW, $imgH) * 0.03));

            [$x, $y] = $this->calculatePosition($position, $imgW, $imgH, $textW, $textH, $margin, true);
            imagettftext($this->image, $fontSize, 0.0, $x + 2, $y + 2, $shadowColor, $fontFile, $text);
            imagettftext($this->image, $fontSize, 0.0, $x, $y, $textColor, $fontFile, $text);
        } else {
            // Fallback nếu máy chủ chưa có file font TTF
            $font = 5;
            $textW = strlen($text) * imagefontwidth($font);
            $textH = imagefontheight($font);
            [$x, $y] = $this->calculatePosition($position, $imgW, $imgH, $textW, $textH, 16, false);
            imagestring($this->image, $font, $x, $y, $text, $textColor);
        }

        return $this;
    }

    /**
     * Đóng dấu logo PNG trong suốt đè lên ảnh chính.
     */
    public function addLogoWatermark(
        string $logoPath,
        int $scalePercent = 20,
        string $position = 'bottom-right',
        int $opacity = 80
    ): self {
        $this->ensureLoaded();
        if (!is_file($logoPath)) {
            throw new RuntimeException('Không tìm thấy tệp logo watermark.');
        }

        $logoProcessor = (new self())->load($logoPath);
        $logoImg = $logoProcessor->image;
        if (!$logoImg instanceof GdImage) {
            return $this;
        }

        $imgW = imagesx($this->image);
        $imgH = imagesy($this->image);
        $scalePercent = max(5, min(80, $scalePercent));
        $opacity = max(5, min(100, $opacity));

        $targetW = max(16, (int) round($imgW * ($scalePercent / 100)));
        $logoSrcW = imagesx($logoImg);
        $logoSrcH = imagesy($logoImg);
        $targetH = max(16, (int) round(($logoSrcH * $targetW) / $logoSrcW));

        $resizedLogo = $this->createTransparentCanvas($targetW, $targetH);
        imagecopyresampled($resizedLogo, $logoImg, 0, 0, 0, 0, $targetW, $targetH, $logoSrcW, $logoSrcH);

        if ($opacity < 100) {
            $this->applyOpacityToImage($resizedLogo, $opacity);
        }

        $margin = max(16, (int) round(min($imgW, $imgH) * 0.03));
        [$dstX, $dstY] = $this->calculatePosition($position, $imgW, $imgH, $targetW, $targetH, $margin, false);

        imagealphablending($this->image, true);
        imagecopy($this->image, $resizedLogo, $dstX, $dstY, 0, 0, $targetW, $targetH);
        imagedestroy($resizedLogo);

        return $this;
    }

    /**
     * Áp dụng toàn bộ pipeline thông số từ JSON/Request lên ảnh đang mở.
     */
    public function applyParams(array $params): self
    {
        if (!empty($params['crop']) && is_array($params['crop'])) {
            $c = $params['crop'];
            if (isset($c['x'], $c['y'], $c['width'], $c['height']) && (int) $c['width'] > 0 && (int) $c['height'] > 0) {
                $this->crop((int) $c['x'], (int) $c['y'], (int) $c['width'], (int) $c['height']);
            }
        }

        if (!empty($params['rotate'])) {
            $this->rotate((float) $params['rotate']);
        }

        if (!empty($params['flip']) && $params['flip'] !== 'none') {
            $this->flip((string) $params['flip']);
        }

        if (!empty($params['resize_width']) && !empty($params['resize_height'])) {
            $this->resize((int) $params['resize_width'], (int) $params['resize_height']);
        }

        if (!empty($params['brightness'])) {
            $this->adjustBrightness((int) $params['brightness']);
        }

        if (!empty($params['contrast'])) {
            $this->adjustContrast((int) $params['contrast']);
        }

        if (!empty($params['blur'])) {
            $this->applyBlur((int) $params['blur']);
        }

        if (!empty($params['sharpen'])) {
            $this->applySharpen((int) $params['sharpen']);
        }

        if (!empty($params['preset']) && $params['preset'] !== 'none') {
            $this->applyPreset((string) $params['preset']);
        }

        if (!empty($params['bg_color'])) {
            $this->compositeBackground((string) $params['bg_color']);
        }

        if (!empty($params['watermark_text'])) {
            $this->addTextWatermark(
                (string) $params['watermark_text'],
                (int) ($params['watermark_size'] ?? 28),
                (string) ($params['watermark_color'] ?? '#FFFFFF'),
                (string) ($params['watermark_position'] ?? 'bottom-right'),
                (int) ($params['watermark_opacity'] ?? 75)
            );
        }

        return $this;
    }

    /**
     * Xuất ảnh ra tệp theo định dạng JPG, PNG hoặc WebP và trả về thông số thực tế.
     *
     * @return array{path:string, size_bytes:int, size_kb:float, width:int, height:int, format:string}
     */
    public function export(string $outputPath, string $format = 'jpg', int $quality = 90): array
    {
        $this->ensureLoaded();

        $format = strtolower($format);
        if (!in_array($format, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $format = 'jpg';
        }
        if ($format === 'jpeg') {
            $format = 'jpg';
        }

        $quality = max(10, min(100, $quality));
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $ok = false;
        switch ($format) {
            case 'png':
                imagesavealpha($this->image, true);
                // Chuyển quality 10..100 thành mức nén PNG 9..0
                $pngCompression = (int) round((100 - $quality) * 9 / 90);
                $pngCompression = max(0, min(9, $pngCompression));
                $ok = imagepng($this->image, $outputPath, $pngCompression);
                break;

            case 'webp':
                imagesavealpha($this->image, true);
                $ok = imagewebp($this->image, $outputPath, $quality);
                break;

            case 'jpg':
            default:
                // JPG không hỗ trợ alpha, phủ nền trắng trước khi xuất
                $w = imagesx($this->image);
                $h = imagesy($this->image);
                $flat = imagecreatetruecolor($w, $h);
                $white = imagecolorallocate($flat, 255, 255, 255);
                imagefill($flat, 0, 0, $white);
                imagecopy($flat, $this->image, 0, 0, 0, 0, $w, $h);
                $ok = imagejpeg($flat, $outputPath, $quality);
                imagedestroy($flat);
                break;
        }

        if (!$ok || !is_file($outputPath)) {
            throw new RuntimeException('Không thể xuất tệp ảnh đầu ra.');
        }

        clearstatcache(true, $outputPath);
        $bytes = (int) filesize($outputPath);

        return [
            'path'       => $outputPath,
            'size_bytes' => $bytes,
            'size_kb'    => round($bytes / 1024, 2),
            'width'      => imagesx($this->image),
            'height'     => imagesy($this->image),
            'format'     => $format,
        ];
    }

    private function ensureLoaded(): void
    {
        if (!$this->image instanceof GdImage) {
            throw new RuntimeException('Chưa có ảnh nào được nạp vào bộ xử lý.');
        }
    }

    private function createTransparentCanvas(int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        imagealphablending($canvas, true);
        return $canvas;
    }

    private function parseHexColor(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return [255, 255, 255];
        }
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private function calculatePosition(
        string $position,
        int $imgW,
        int $imgH,
        int $objW,
        int $objH,
        int $margin,
        bool $isTtfBaseline
    ): array {
        $yOffset = $isTtfBaseline ? $objH : 0;

        return match ($position) {
            'top-left'     => [$margin, $margin + $yOffset],
            'top-right'    => [max($margin, $imgW - $objW - $margin), $margin + $yOffset],
            'bottom-left'  => [$margin, max($margin + $yOffset, $imgH - $objH - $margin + $yOffset)],
            'center'       => [
                (int) round(($imgW - $objW) / 2),
                (int) round(($imgH - $objH) / 2) + $yOffset,
            ],
            default        => [
                max($margin, $imgW - $objW - $margin),
                max($margin + $yOffset, $imgH - $objH - $margin + $yOffset),
            ],
        };
    }

    private function applyOpacityToImage(GdImage $img, int $opacityPercent): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $factor = $opacityPercent / 100;

        imagealphablending($img, false);
        imagesavealpha($img, true);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($img, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha === 127) {
                    continue;
                }
                $newAlpha = (int) round(127 - (127 - $alpha) * $factor);
                $newAlpha = max(0, min(127, $newAlpha));
                $color = imagecolorallocatealpha(
                    $img,
                    ($rgba >> 16) & 0xFF,
                    ($rgba >> 8) & 0xFF,
                    $rgba & 0xFF,
                    $newAlpha
                );
                imagesetpixel($img, $x, $y, $color);
            }
        }
    }

    private function resolveFontPath(): ?string
    {
        $preferred = FONTS_DIR . '/BeVietnamPro-Bold.ttf';
        if (is_file($preferred)) {
            return $preferred;
        }

        $fonts = glob(FONTS_DIR . '/*.ttf');
        if ($fonts !== false && count($fonts) > 0) {
            return $fonts[0];
        }

        // Fallback trên Windows (Laragon/XAMPP)
        $winArial = 'C:/Windows/Fonts/arial.ttf';
        if (is_file($winArial)) {
            return $winArial;
        }

        return null;
    }
}
