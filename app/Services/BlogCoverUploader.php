<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BlogPost;

final class BlogCoverUploader
{
    public const MAX_BYTES = 5242880;

    private const WEB_DIR = '/uploads/blog/';

    /**
     * @param array<string, mixed>|null $file
     * @return array{path: ?string, error: ?string}
     */
    public static function store(?array $file, string $webDir = self::WEB_DIR, string $prefix = 'blog'): array
    {
        if ($file === null || !isset($file['error'])) {
            return ['path' => null, 'error' => null];
        }
        $error = (int) $file['error'];
        if ($error === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return ['path' => null, 'error' => 'Image must be 5 MB or smaller.'];
        }
        if ($error !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'The image could not be uploaded.'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['path' => null, 'error' => 'The image could not be uploaded.'];
        }

        $checked = self::inspect($tmp, $size);
        if ($checked['error'] !== null || $checked['extension'] === null) {
            return ['path' => null, 'error' => $checked['error'] ?? 'Use a JPG, PNG, or WebP image.'];
        }

        if (!preg_match('#^/uploads/[a-z0-9-]+/$#', $webDir) || !preg_match('/^[a-z0-9-]+$/', $prefix)) {
            return ['path' => null, 'error' => 'The image could not be saved.'];
        }

        $dir = self::directoryFor($webDir);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['path' => null, 'error' => 'The image could not be saved. Check the upload folder permissions.'];
        }

        $name = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $checked['extension'];
        $dest = $dir . DIRECTORY_SEPARATOR . $name;
        if (!@move_uploaded_file($tmp, $dest)) {
            return ['path' => null, 'error' => 'The image could not be saved. Check the upload folder permissions.'];
        }

        return ['path' => $webDir . $name, 'error' => null];
    }

    /**
     * @return array{extension: ?string, error: ?string}
     */
    public static function inspect(string $path, int $size): array
    {
        if ($size < 1) {
            return ['extension' => null, 'error' => 'The selected image is empty.'];
        }
        if ($size > self::MAX_BYTES) {
            return ['extension' => null, 'error' => 'Image must be 5 MB or smaller.'];
        }
        if (!is_file($path)) {
            return ['extension' => null, 'error' => 'The image could not be uploaded.'];
        }

        $mime = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $info = finfo_open(FILEINFO_MIME_TYPE);
            if ($info !== false) {
                $detected = finfo_file($info, $path);
                finfo_close($info);
                if (is_string($detected) && $detected !== '') {
                    $mime = $detected;
                }
            }
        }

        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($map[$mime]) || !self::signatureMatches($path, $map[$mime])) {
            return ['extension' => null, 'error' => 'Use a JPG, PNG, or WebP image.'];
        }

        $image = @getimagesize($path);
        if (!is_array($image) || (int) ($image[0] ?? 0) < 1 || (int) ($image[1] ?? 0) < 1) {
            return ['extension' => null, 'error' => 'Use a JPG, PNG, or WebP image.'];
        }

        return ['extension' => $map[$mime], 'error' => null];
    }

    public static function isSafePath(string $path): bool
    {
        $path = trim($path);
        if ($path === '') {
            return true;
        }

        return preg_match('#^/(images|uploads)/[A-Za-z0-9][A-Za-z0-9._/-]*$#', $path) === 1
            && !str_contains($path, '..');
    }

    public static function isManaged(string $webPath): bool
    {
        return str_starts_with(trim($webPath), self::WEB_DIR);
    }

    public static function deleteFile(string $webPath): void
    {
        $full = self::absolutePath($webPath);
        if ($full !== null && is_file($full)) {
            @unlink($full);
        }
    }

    public static function deleteIfUnreferenced(string $webPath): void
    {
        $webPath = trim($webPath);
        if (!self::isManaged($webPath)) {
            return;
        }
        try {
            if (BlogPost::countWithCover($webPath) > 0) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }
        self::deleteFile($webPath);
    }

    private static function directory(): string
    {
        return self::directoryFor(self::WEB_DIR);
    }

    public static function directoryFor(string $webDir): string
    {
        if (!preg_match('#^/uploads/[a-z0-9-]+/$#', $webDir)) {
            $webDir = self::WEB_DIR;
        }
        $folder = trim($webDir, '/');
        $parts = $folder === '' ? [] : explode('/', $folder);

        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $parts);
    }

    private static function absolutePath(string $webPath): ?string
    {
        if (!self::isManaged($webPath)) {
            return null;
        }
        $base = realpath(self::directory());
        if ($base === false) {
            return null;
        }
        $name = basename(str_replace('\\', '/', $webPath));
        if ($name === '' || $name === '.' || $name === '..') {
            return null;
        }
        $full = $base . DIRECTORY_SEPARATOR . $name;
        $real = realpath($full);
        if ($real === false || !str_starts_with($real, $base)) {
            return null;
        }

        return $real;
    }

    private static function signatureMatches(string $path, string $extension): bool
    {
        $head = file_get_contents($path, false, null, 0, 16);
        if (!is_string($head)) {
            return false;
        }
        if ($extension === 'jpg') {
            return str_starts_with($head, "\xFF\xD8\xFF");
        }
        if ($extension === 'png') {
            return str_starts_with($head, "\x89PNG");
        }

        return str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP';
    }
}
