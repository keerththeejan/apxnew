<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Homepage banner variants — single continuous 4:1 display canvas (2048 × 512).
 *
 * Fit mode: CONTAIN. The complete original is scaled proportionally into the
 * canvas and centred (or edge-aligned). Empty areas use a clean solid colour
 * sampled from the artwork edges. No crop, stretch, blur fill, or duplicated
 * side panels. The original upload file is left untouched.
 */
final class BannerImageSet
{
    public const STANDARD_WIDTH = 2048;

    public const STANDARD_HEIGHT = 512;

    public const TARGET_RATIO = 4.0;

    public const FIT_MODE = 'contain';

    public const MAX_UPLOAD_BYTES = 5_242_880; // 5 MB

    /**
     * Responsive 4:1 frames derived from the 2048×512 standard.
     * Each frame contains the complete original proportionally (never crop).
     *
     * @var array<string, array{0:int,1:int}>
     */
    public const TARGETS = [
        'desktop' => [2048, 512],
        'tablet' => [1024, 256],
        'mobile' => [768, 192],
    ];

    /** @return array{0:int,1:int} alignment bias x,y as 0-100 (placement inside canvas) */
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
     * Informational note when the source ratio differs from 4:1 (letterbox/pillarbox expected).
     */
    public static function compositionWarning(int $srcW, int $srcH): ?string
    {
        if ($srcW < 1 || $srcH < 1) {
            return null;
        }
        $ratio = $srcW / $srcH;
        $delta = abs($ratio - self::TARGET_RATIO) / self::TARGET_RATIO;
        if ($delta < 0.04) {
            return null;
        }

        return 'Source is not exactly 4:1. The complete image is kept (CONTAIN). '
            . 'Matching canvas bars fill unused space — nothing is cropped or stretched.';
    }

    /**
     * @return array{desktop:string,tablet:string,mobile:string,width:int,height:int,warning:?string,fit:string}|null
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

        $warning = self::compositionWarning($srcW, $srcH);
        [$alignX, $alignY] = self::focus($position);
        $pad = self::samplePadColors($src, $srcW, $srcH);
        $dir = dirname($absoluteOriginal);
        $base = pathinfo($absoluteOriginal, PATHINFO_FILENAME);
        $useWebp = function_exists('imagewebp');
        $ext = $useWebp ? 'webp' : 'jpg';
        $publicRoot = self::publicRootFrom($absoluteOriginal);
        $out = [];

        foreach (self::TARGETS as $key => $size) {
            $canvas = self::renderContain($src, $srcW, $srcH, $size[0], $size[1], $alignX, $alignY, $pad);
            if ($canvas === null) {
                continue;
            }
            $filename = $base . '-' . $key . '.' . $ext;
            $dest = $dir . DIRECTORY_SEPARATOR . $filename;
            $ok = $useWebp ? @imagewebp($canvas, $dest, 88) : @imagejpeg($canvas, $dest, 90);
            imagedestroy($canvas);
            if ($ok) {
                $web = self::webPathFromAbsolute($dest, $publicRoot);
                if ($web !== null) {
                    $out[$key] = $web;
                }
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
            'warning' => $warning,
            'fit' => self::FIT_MODE,
        ];
    }

    private static function publicRootFrom(string $absoluteOriginal): string
    {
        $normalized = str_replace('\\', '/', $absoluteOriginal);
        $marker = '/public/';
        $pos = strpos($normalized, $marker);
        if ($pos === false) {
            return dirname($absoluteOriginal, 3);
        }

        return str_replace('/', DIRECTORY_SEPARATOR, substr($normalized, 0, $pos + strlen('/public')));
    }

    private static function webPathFromAbsolute(string $absoluteFile, string $publicRoot): ?string
    {
        $abs = str_replace('\\', '/', $absoluteFile);
        $root = rtrim(str_replace('\\', '/', $publicRoot), '/');
        if (!str_starts_with($abs, $root . '/')) {
            return null;
        }

        return substr($abs, strlen($root));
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

    /**
     * Sample left/right edge colours for a matching letterbox / pillarbox fill.
     *
     * @return array{left:array{0:int,1:int,2:int},right:array{0:int,1:int,2:int}}
     */
    private static function samplePadColors(\GdImage $src, int $srcW, int $srcH): array
    {
        $sampleEdge = static function (\GdImage $im, int $x, int $h): array {
            $r = $g = $b = 0;
            $n = 0;
            $step = max(1, (int) floor($h / 24));
            for ($y = 0; $y < $h; $y += $step) {
                $c = imagecolorat($im, $x, $y);
                $r += ($c >> 16) & 255;
                $g += ($c >> 8) & 255;
                $b += $c & 255;
                $n++;
            }
            if ($n < 1) {
                return [8, 43, 85];
            }

            return [(int) round($r / $n), (int) round($g / $n), (int) round($b / $n)];
        };

        return [
            'left' => $sampleEdge($src, 0, $srcH),
            'right' => $sampleEdge($src, max(0, $srcW - 1), $srcH),
        ];
    }

    /**
     * CONTAIN: scale proportionally to fit entirely inside dstW×dstH; pad remainder.
     *
     * @param array{left:array{0:int,1:int,2:int},right:array{0:int,1:int,2:int}} $pad
     * @return \GdImage|null
     */
    private static function renderContain(
        \GdImage $src,
        int $srcW,
        int $srcH,
        int $dstW,
        int $dstH,
        int $alignX,
        int $alignY,
        array $pad
    ) {
        $canvas = imagecreatetruecolor($dstW, $dstH);
        if ($canvas === false) {
            return null;
        }

        self::fillMatchingBackground($canvas, $dstW, $dstH, $pad);

        $scale = min($dstW / $srcW, $dstH / $srcH);
        $drawW = max(1, (int) round($srcW * $scale));
        $drawH = max(1, (int) round($srcH * $scale));
        // Never exceed canvas (rounding).
        $drawW = min($drawW, $dstW);
        $drawH = min($drawH, $dstH);

        $maxX = max(0, $dstW - $drawW);
        $maxY = max(0, $dstH - $drawH);
        $dx = (int) round($maxX * (max(0, min(100, $alignX)) / 100));
        $dy = (int) round($maxY * (max(0, min(100, $alignY)) / 100));

        imagecopyresampled(
            $canvas,
            $src,
            $dx,
            $dy,
            0,
            0,
            $drawW,
            $drawH,
            $srcW,
            $srcH
        );

        return $canvas;
    }

    /**
     * Clean solid matching fill (averaged edge colour, slightly darkened).
     * Avoids blur / duplicated side panels while keeping empty canvas areas quiet.
     *
     * @param array{left:array{0:int,1:int,2:int},right:array{0:int,1:int,2:int}} $pad
     */
    private static function fillMatchingBackground(\GdImage $canvas, int $dstW, int $dstH, array $pad): void
    {
        $l = $pad['left'];
        $r = $pad['right'];
        $mid = [
            (int) max(0, min(255, round((($l[0] + $r[0]) / 2) * 0.78))),
            (int) max(0, min(255, round((($l[1] + $r[1]) / 2) * 0.78))),
            (int) max(0, min(255, round((($l[2] + $r[2]) / 2) * 0.78))),
        ];
        $color = imagecolorallocate($canvas, $mid[0], $mid[1], $mid[2]);
        if ($color !== false) {
            imagefilledrectangle($canvas, 0, 0, $dstW - 1, $dstH - 1, $color);
        }
    }
}
