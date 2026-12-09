<?php
declare(strict_types=1);

/**
 * Bộ tạo file ZIP chuẩn PKZIP thuần PHP (dùng làm fallback khi máy chủ chưa bật extension=zip).
 */
class SimpleZipWriter
{
    /** @var array<int, array{name:string, crc:int, size:int, compSize:int, offset:int, dosTime:int, dosDate:int}> */
    private array $entries = [];
    private string $buffer = '';

    public function addFile(string $filePath, string $entryName): void
    {
        if (!is_file($filePath)) {
            return;
        }
        $data = file_get_contents($filePath);
        if ($data === false) {
            return;
        }
        $this->addFromString($entryName, $data);
    }

    public function addFromString(string $entryName, string $data): void
    {
        $name = str_replace('\\', '/', ltrim($entryName, '/'));
        $uncompressedSize = strlen($data);
        $crc = crc32($data);
        $useDeflate = function_exists('gzdeflate');
        $compressedData = $useDeflate ? gzdeflate($data, 6) : $data;
        if ($compressedData === false) {
            $useDeflate = false;
            $compressedData = $data;
        }
        $compressedSize = strlen($compressedData);
        $method = $useDeflate ? 8 : 0;

        $time = getdate();
        $dosTime = (($time['hours'] << 11) | ($time['minutes'] << 5) | ($time['seconds'] >> 1));
        $dosDate = ((($time['year'] - 1980) << 9) | ($time['mon'] << 5) | $time['mday']);

        $offset = strlen($this->buffer);

        // Local file header
        $this->buffer .= pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0,
            $method,
            $dosTime,
            $dosDate,
            $crc,
            $compressedSize,
            $uncompressedSize,
            strlen($name),
            0
        );
        $this->buffer .= $name . $compressedData;

        $this->entries[] = [
            'name'     => $name,
            'crc'      => $crc,
            'size'     => $uncompressedSize,
            'compSize' => $compressedSize,
            'offset'   => $offset,
            'dosTime'  => $dosTime,
            'dosDate'  => $dosDate,
            'method'   => $method,
        ];
    }

    public function save(string $outputPath): bool
    {
        $centralDir = '';
        foreach ($this->entries as $e) {
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                $e['method'],
                $e['dosTime'],
                $e['dosDate'],
                $e['crc'],
                $e['compSize'],
                $e['size'],
                strlen($e['name']),
                0,
                0,
                0,
                0,
                32,
                $e['offset']
            );
            $centralDir .= $e['name'];
        }

        $cdOffset = strlen($this->buffer);
        $cdSize = strlen($centralDir);
        $count = count($this->entries);

        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            $cdSize,
            $cdOffset,
            0
        );

        return file_put_contents($outputPath, $this->buffer . $centralDir . $eocd) !== false;
    }
}
