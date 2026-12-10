<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Driver;

final class DriverImageUploader
{
    private const WEB_DIR = '/uploads/drivers/';

    /**
     * @param array<string, mixed>|null $file
     * @return array{path: ?string, error: ?string}
     */
    public static function store(?array $file): array
    {
        return BlogCoverUploader::store($file, self::WEB_DIR, 'driver');
    }

    public static function isSafePath(string $path): bool
    {
        return BlogCoverUploader::isSafePath($path);
    }

    public static function deleteIfUnreferenced(string $webPath): void
    {
        if (!self::isManaged($webPath)) {
            return;
        }
        if (Driver::countWithImage($webPath) > 0) {
            return;
        }
        self::deleteFile($webPath);
    }

    public static function isManaged(string $webPath): bool
    {
        return str_starts_with(str_replace('\\', '/', $webPath), self::WEB_DIR);
    }

    public static function deleteFile(string $webPath): void
    {
        $full = self::absolutePath($webPath);
        if ($full !== null && is_file($full)) {
            @unlink($full);
        }
    }

    private static function absolutePath(string $webPath): ?string
    {
        if (!self::isManaged($webPath)) {
            return null;
        }
        $base = realpath(BlogCoverUploader::directoryFor(self::WEB_DIR));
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
}
