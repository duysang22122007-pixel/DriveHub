<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use PDO;
use RuntimeException;

final class VehicleImageStorage
{
    private const MAX_SIZE = 5242880;
    private const MAX_WIDTH = 1280;
    private const MAX_HEIGHT = 720;
    private const UPLOAD_PREFIX = 'assets/uploads/vehicles/';

    /**
     * Store a validated vehicle image and return its public-relative path.
     *
     * @param bool $normalize Downscale oversized images to the storage limits (max 1280x720).
     */
    public function store(Request $request, bool $normalize = false): ?string
    {
        $file = $request->file('image');
        if ($file === null) {
            return null;
        }
        if (!is_array($file)) {
            throw new \InvalidArgumentException('Tệp hình ảnh không hợp lệ.');
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            $message = in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Hình ảnh phải có dung lượng tối đa 5 MB.'
                : 'Không thể nhận tệp hình ảnh đã tải lên.';
            throw new \InvalidArgumentException($message);
        }

        $temporaryPath = $file['tmp_name'] ?? null;
        $filename = $file['name'] ?? null;
        $reportedSize = $file['size'] ?? null;
        if (
            !is_string($temporaryPath)
            || !is_uploaded_file($temporaryPath)
            || !is_string($filename)
            || !is_int($reportedSize)
            || $reportedSize < 1
            || $reportedSize > self::MAX_SIZE
        ) {
            throw new \InvalidArgumentException('Hình ảnh phải có dung lượng tối đa 5 MB.');
        }

        $actualSize = filesize($temporaryPath);
        if ($actualSize === false || $actualSize !== $reportedSize || $actualSize < 1 || $actualSize > self::MAX_SIZE) {
            throw new \InvalidArgumentException('Dung lượng hình ảnh không hợp lệ hoặc vượt quá 5 MB.');
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedTypes = [
            'jpg' => ['mime' => 'image/jpeg', 'stored_extension' => 'jpg'],
            'jpeg' => ['mime' => 'image/jpeg', 'stored_extension' => 'jpg'],
            'png' => ['mime' => 'image/png', 'stored_extension' => 'png'],
            'webp' => ['mime' => 'image/webp', 'stored_extension' => 'webp'],
        ];
        if (!isset($allowedTypes[$extension])) {
            throw new \InvalidArgumentException('Chỉ chấp nhận ảnh JPG, JPEG, PNG hoặc WEBP.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $image = getimagesize($temporaryPath);
        if (
            !is_string($mime)
            || $mime !== $allowedTypes[$extension]['mime']
            || $image === false
            || ($image['mime'] ?? null) !== $mime
            || $image[0] * $image[1] > 20000000
        ) {
            throw new \InvalidArgumentException('Tệp tải lên không phải ảnh JPG, JPEG, PNG hoặc WEBP hợp lệ.');
        }

        $directory = dirname(__DIR__, 2) . '/public/' . self::UPLOAD_PREFIX;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh phương tiện.');
        }

        do {
            $storedName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$extension]['stored_extension'];
            $destination = $directory . $storedName;
        } while (file_exists($destination));

        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException('Không thể lưu ảnh phương tiện đã tải lên.');
        }

        if ($normalize) {
            try {
                $this->normalizeImage($destination, $allowedTypes[$extension]['stored_extension']);
            } catch (\Throwable $exception) {
                @unlink($destination);
                if ($exception instanceof \InvalidArgumentException) {
                    throw $exception;
                }

                throw new \InvalidArgumentException('Không thể xử lý hình ảnh đã tải lên.');
            }
        }

        return self::UPLOAD_PREFIX . $storedName;
    }

    /**
     * Download an image from a safe HTTPS URL, validate it and store it as a managed upload.
     */
    public function storeFromUrl(string $url): string
    {
        $binary = $this->downloadHttpsImage($url);
        if ($binary === '' || strlen($binary) > self::MAX_SIZE) {
            throw new \InvalidArgumentException('Hình ảnh phải có dung lượng tối đa 5 MB.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'drivehub_vehicle_');
        if ($temporaryPath === false) {
            throw new RuntimeException('Không thể tạo tệp tạm để lưu ảnh.');
        }

        if (file_put_contents($temporaryPath, $binary) === false) {
            @unlink($temporaryPath);
            throw new RuntimeException('Không thể lưu tạm ảnh đã tải về.');
        }

        try {
            $extension = $this->validateDownloadedImage($temporaryPath);
            $this->normalizeImage($temporaryPath, $extension);

            $directory = $this->uploadDirectory();
            $this->ensureUploadDirectory($directory);

            do {
                $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
                $destination = $directory . $storedName;
            } while (file_exists($destination));

            if (!@rename($temporaryPath, $destination)) {
                if (!@copy($temporaryPath, $destination)) {
                    throw new RuntimeException('Không thể lưu ảnh phương tiện đã tải về.');
                }
                @unlink($temporaryPath);
            }

            return self::UPLOAD_PREFIX . $storedName;
        } catch (\Throwable $exception) {
            @unlink($temporaryPath);
            throw $exception;
        }
    }

    public function publicUrl(?string $path): ?string
    {
        if (!is_string($path) || $path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            return null;
        }

        if (str_starts_with($path, self::UPLOAD_PREFIX)) {
            $name = substr($path, strlen(self::UPLOAD_PREFIX));
            if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $name) !== 1) {
                return null;
            }
        } elseif (!str_starts_with($path, 'assets/images/')) {
            return null;
        }

        $publicRoot = dirname(__DIR__, 2) . '/public/';
        if (!is_file($publicRoot . $path)) {
            return null;
        }

        return url($path);
    }

    /**
     * Delete a managed upload only after no vehicle references it.
     */
    public function deleteIfUnused(PDO $pdo, ?string $path): bool
    {
        $absolutePath = $this->managedAbsolutePath($path);
        if ($absolutePath === null) {
            return true;
        }

        $statement = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE image_path = :path');
        $statement->execute(['path' => $path]);
        if ((int) $statement->fetchColumn() > 0) {
            return true;
        }

        if (!file_exists($absolutePath)) {
            return true;
        }

        return unlink($absolutePath);
    }

    private function uploadDirectory(): string
    {
        return dirname(__DIR__, 2) . '/public/' . self::UPLOAD_PREFIX;
    }

    private function ensureUploadDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh phương tiện.');
        }
    }

    /**
     * Validate a downloaded temporary file and return its canonical stored extension.
     */
    private function validateDownloadedImage(string $path): string
    {
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > self::MAX_SIZE) {
            throw new \InvalidArgumentException('Hình ảnh phải có dung lượng tối đa 5 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $image = @getimagesize($path);
        if (
            !is_string($mime)
            || !isset($map[$mime])
            || $image === false
            || ($image['mime'] ?? null) !== $mime
            || $image[0] < 1
            || $image[1] < 1
            || $image[0] * $image[1] > 20000000
        ) {
            throw new \InvalidArgumentException('URL không trả về ảnh JPG, JPEG, PNG hoặc WEBP hợp lệ.');
        }

        return $map[$mime];
    }

    /**
     * Downscale an image in place to the storage limits, preserving aspect ratio.
     */
    private function normalizeImage(string $path, string $extension): void
    {
        $info = @getimagesize($path);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new \InvalidArgumentException('Tệp hình ảnh không hợp lệ.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $scale = min(1.0, self::MAX_WIDTH / $width, self::MAX_HEIGHT / $height);
        if ($scale >= 1.0) {
            return;
        }

        $targetWidth = max(1, (int) floor($width * $scale));
        $targetHeight = max(1, (int) floor($height * $scale));

        switch ($extension) {
            case 'jpg':
                $source = @imagecreatefromjpeg($path);
                break;
            case 'png':
                $source = @imagecreatefrompng($path);
                break;
            case 'webp':
                $source = @imagecreatefromwebp($path);
                break;
            default:
                throw new \InvalidArgumentException('Định dạng ảnh không được hỗ trợ.');
        }
        if ($source === false) {
            throw new \InvalidArgumentException('Không thể đọc dữ liệu hình ảnh.');
        }

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($target === false) {
            imagedestroy($source);
            throw new \InvalidArgumentException('Không thể xử lý kích thước hình ảnh.');
        }

        if ($extension === 'png' || $extension === 'webp') {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $transparent);
        }

        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height
        );

        switch ($extension) {
            case 'jpg':
                $written = imagejpeg($target, $path, 85);
                break;
            case 'png':
                $written = imagepng($target, $path, 6);
                break;
            case 'webp':
                $written = imagewebp($target, $path, 85);
                break;
            default:
                $written = false;
        }

        imagedestroy($source);
        imagedestroy($target);

        if ($written !== true) {
            throw new \InvalidArgumentException('Không thể xử lý kích thước hình ảnh.');
        }
    }

    /**
     * Download an HTTPS image following validated redirects with DNS-rebinding protection.
     */
    private function downloadHttpsImage(string $url): string
    {
        $current = trim($url);
        for ($attempt = 0; $attempt < 4; $attempt++) {
            [$host, $resolve] = $this->assertSafeUrl($current);

            $buffer = '';
            $tooLarge = false;
            $handle = curl_init();
            $options = [
                CURLOPT_URL => $current,
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_MAXFILESIZE => self::MAX_SIZE,
                CURLOPT_USERAGENT => 'DriveHubVehicleImage/1.0',
                CURLOPT_HTTPHEADER => ['Accept: image/jpeg,image/png,image/webp'],
                CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$buffer, &$tooLarge): int {
                    if (strlen($buffer) + strlen($chunk) > self::MAX_SIZE) {
                        $tooLarge = true;

                        return 0;
                    }
                    $buffer .= $chunk;

                    return strlen($chunk);
                },
            ];
            if ($resolve !== null) {
                $options[CURLOPT_RESOLVE] = [$resolve];
            }
            curl_setopt_array($handle, $options);

            $result = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $redirect = curl_getinfo($handle, CURLINFO_REDIRECT_URL);
            $error = curl_error($handle);
            curl_close($handle);

            if ($tooLarge) {
                throw new \InvalidArgumentException('Hình ảnh từ URL vượt quá 5 MB.');
            }
            if ($result === false) {
                throw new \InvalidArgumentException(
                    'Không thể tải ảnh từ URL' . ($error !== '' ? ': ' . $error : '.')
                );
            }
            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                if (!is_string($redirect) || $redirect === '') {
                    throw new \InvalidArgumentException('URL chuyển hướng không hợp lệ.');
                }
                $current = $redirect;
                continue;
            }
            if ($status < 200 || $status >= 300) {
                throw new \InvalidArgumentException('URL trả về mã lỗi ' . $status . '.');
            }
            if ($buffer === '') {
                throw new \InvalidArgumentException('URL không trả về dữ liệu ảnh.');
            }

            return $buffer;
        }

        throw new \InvalidArgumentException('URL chuyển hướng quá nhiều lần.');
    }

    /**
     * @return array{0: string, 1: ?string} Normalized host and optional CURLOPT_RESOLVE pin.
     */
    private function assertSafeUrl(string $url): array
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            throw new \InvalidArgumentException('Chỉ chấp nhận URL hình ảnh HTTPS.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('URL hình ảnh không hợp lệ.');
        }
        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            throw new \InvalidArgumentException('URL hình ảnh chỉ được dùng cổng 443.');
        }

        $host = (string) ($parts['host'] ?? '');
        if ($host === '') {
            throw new \InvalidArgumentException('URL hình ảnh không hợp lệ.');
        }

        $lowerHost = strtolower(trim($host, '[]'));
        if (
            $lowerHost === 'localhost'
            || str_ends_with($lowerHost, '.localhost')
            || str_ends_with($lowerHost, '.local')
            || str_ends_with($lowerHost, '.internal')
        ) {
            throw new \InvalidArgumentException('Không được tải ảnh từ địa chỉ nội bộ.');
        }

        if (filter_var($lowerHost, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            if (!$this->isPublicIpv4($lowerHost)) {
                throw new \InvalidArgumentException('Không được tải ảnh từ địa chỉ IP nội bộ.');
            }

            return [$lowerHost, null];
        }
        if (filter_var($lowerHost, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            throw new \InvalidArgumentException('Không hỗ trợ URL dạng địa chỉ IPv6.');
        }

        $addresses = $this->resolveIpv4($lowerHost);
        if ($addresses === []) {
            throw new \InvalidArgumentException('Không thể phân giải tên miền của URL ảnh.');
        }
        foreach ($addresses as $address) {
            if (!$this->isPublicIpv4($address)) {
                throw new \InvalidArgumentException('Không được tải ảnh từ địa chỉ IP nội bộ.');
            }
        }

        return [$lowerHost, $lowerHost . ':443:' . $addresses[0]];
    }

    /**
     * @return list<string>
     */
    private function resolveIpv4(string $host): array
    {
        $addresses = @gethostbynamel($host);
        if (!is_array($addresses)) {
            return [];
        }

        $unique = [];
        foreach ($addresses as $address) {
            if (is_string($address) && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                $unique[$address] = true;
            }
        }

        return array_keys($unique);
    }

    private function isPublicIpv4(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }
        if (
            filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) === false
        ) {
            return false;
        }

        $long = ip2long($ip);
        if ($long === false) {
            return false;
        }
        $long &= 0xFFFFFFFF;

        $blocked = [
            ['0.0.0.0', 8],
            ['10.0.0.0', 8],
            ['100.64.0.0', 10],
            ['127.0.0.0', 8],
            ['169.254.0.0', 16],
            ['172.16.0.0', 12],
            ['192.0.0.0', 24],
            ['192.0.2.0', 24],
            ['192.168.0.0', 16],
            ['198.18.0.0', 15],
            ['198.51.100.0', 24],
            ['203.0.113.0', 24],
            ['224.0.0.0', 4],
            ['240.0.0.0', 4],
        ];
        foreach ($blocked as [$base, $bits]) {
            $baseLong = ip2long($base);
            if ($baseLong === false) {
                continue;
            }
            $mask = $bits >= 32 ? 0xFFFFFFFF : ((0xFFFFFFFF << (32 - $bits)) & 0xFFFFFFFF);
            if (($long & $mask) === ($baseLong & $mask)) {
                return false;
            }
        }

        return true;
    }

    private function managedAbsolutePath(?string $path): ?string
    {
        if (
            !is_string($path)
            || preg_match(
                '#\A' . preg_quote(self::UPLOAD_PREFIX, '#') . '[a-f0-9]{32}\.(?:jpg|png|webp)\z#',
                $path
            ) !== 1
        ) {
            return null;
        }

        $directory = dirname(__DIR__, 2) . '/public/' . self::UPLOAD_PREFIX;
        $realDirectory = realpath($directory);
        $absolutePath = $directory . substr($path, strlen(self::UPLOAD_PREFIX));
        $realPath = realpath($absolutePath);
        if (
            $realDirectory === false
            || $realPath === false
            || !is_file($realPath)
            || is_link($absolutePath)
            || !str_starts_with($realPath, $realDirectory . DIRECTORY_SEPARATOR)
        ) {
            return null;
        }

        return $realPath;
    }
}
