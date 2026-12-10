<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Builds cover-cropped desktop, tablet and mobile banner files from an original upload.
 * The original file is left untouched. Images are never stretched.
 */
final class BannerImageSet
{
    /** @var array<string, array{0:int,1:int}> */
    public const TARGETS = [
        'desktop' => [1920, 800],
        'tablet' => [1024, 768],
        'mobile' => [768, 1000],
    ];

    /** @return array{0:int,1:int} focus x,y as 0-100 */
    public static function focus(string $position): array
    {
        return match ($position) {
            'left' => [0, 50],
            'right' => [100, 50],
            'top' => [50, 0],
            'bottom' => [50, 100],
            default => [50, 50],
        };
    }

    /**
     * @return array{desktop:string,tablet:string,mobile:string,width:int,height:int}|null
     */
    public static function generate(string $absoluteOriginal, string $position): ?array
    {
        if (!is_file($absoluteOriginal) || !function_exists('imagecreatetruecolor')) {
            return null;
        }
        $info = @getimagesize($absoluteOriginal);
        if ($info === false) {
            return null;
        }
        $src = self::load($absoluteOriginal, (int) ($info[2] ?? 0));
        if ($src === null) {
            return null;
        }
        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW < 1 || $srcH < 1) {
            imagedestroy($src);

            return null;
        }

        $fit = $position === 'fit';
        [$focusX, $focusY] = self::focus($position);
        $dir = dirname($absoluteOriginal);
        $base = pathinfo($absoluteOriginal, PATHINFO_FILENAME);
        $useWebp = function_exists('imagewebp');
        $ext = $useWebp ? 'webp' : 'jpg';
        $out = [];

        foreach (self::TARGETS as $key => $size) {
            $canvas = self::render($src, $srcW, $srcH, $size[0], $size[1], $focusX, $focusY, $fit);
            if ($canvas === null) {
                continue;
            }
            $filename = $base . '-' . $key . '.' . $ext;
            $dest = $dir . DIRECTORY_SEPARATOR . $filename;
            $ok = $useWebp ? imagewebp($canvas, $dest, 82) : imagejpeg($canvas, $dest, 86);
            imagedestroy($canvas);
            if ($ok) {
                $out[$key] = '/uploads/banners/' . $filename;
            }
        }
        imagedestroy($src);
        if (!isset($out['desktop'], $out['tablet'], $out['mobile'])) {
            return null;
        }

        return [
            'desktop' => $out['desktop'],
            'tablet' => $out['tablet'],
            'mobile' => $out['mobile'],
            'width' => $srcW,
            'height' => $srcH,
        ];
    }

    /** @return \GdImage|null */
    private static function load(string $path, int $type)
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            default => false,
        };

        return $image instanceof \GdImage ? $image : null;
    }

    /** @return \GdImage|null */
    private static function render(\GdImage $src, int $srcW, int $srcH, int $dstW, int $dstH, int $focusX, int $focusY, bool $contain)
    {
        $canvas = imagecreatetruecolor($dstW, $dstH);
        if ($canvas === false) {
            return null;
        }
        $navy = imagecolorallocate($canvas, 8, 43, 85);
        imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $navy);

        if ($contain) {
            $scale = min($dstW / $srcW, $dstH / $srcH);
            $drawW = max(1, (int) round($srcW * $scale));
            $drawH = max(1, (int) round($srcH * $scale));
            $dx = (int) floor(($dstW - $drawW) / 2);
            $dy = (int) floor(($dstH - $drawH) / 2);
            imagecopyresampled($canvas, $src, $dx, $dy, 0, 0, $drawW, $drawH, $srcW, $srcH);

            return $canvas;
        }

        $scale = max($dstW / $srcW, $dstH / $srcH);
        $cropW = $dstW / $scale;
        $cropH = $dstH / $scale;
        $maxX = max(0, $srcW - $cropW);
        $maxY = max(0, $srcH - $cropH);
        $sx = (int) round($maxX * (max(0, min(100, $focusX)) / 100));
        $sy = (int) round($maxY * (max(0, min(100, $focusY)) / 100));
        imagecopyresampled($canvas, $src, 0, 0, $sx, $sy, $dstW, $dstH, (int) round($cropW), (int) round($cropH));

        return $canvas;
    }
}
