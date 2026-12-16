<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use GdImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ProductImageFraming
{
    private const SAMPLE_SIZE = 160;

    private const BACKGROUND_THRESHOLD = 244;

    private const MIN_CROP_AREA = 0.01;

    private const MAX_CROP_AREA = 0.85;

    private const PADDING_RATIO = 0.07;

    private const MAX_PIXELS = 30_000_000;

    /** @return array{class: string, style: string}|null */
    public static function forPath(?string $path): ?array
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        try {
            $file = Storage::disk('public')->path($path);

            if (! is_file($file) || ! is_readable($file)) {
                return null;
            }

            $metadata = @getimagesize($file);
            $width = (int) ($metadata[0] ?? 0);
            $height = (int) ($metadata[1] ?? 0);
            $mime = (string) ($metadata['mime'] ?? '');

            if ($width < 1 || $height < 1 || $mime === '') {
                return null;
            }

            $cacheKey = 'storefront:product-image-framing:v1:'.sha1(
                $path.'|'.(@filemtime($file) ?: 0).'|'.(@filesize($file) ?: 0)
            );

            try {
                $cached = Cache::remember(
                    $cacheKey,
                    now()->addDays(30),
                    static fn (): array => ['style' => self::compute($file, $width, $height, $mime)],
                );
            } catch (Throwable) {
                $cached = ['style' => self::compute($file, $width, $height, $mime)];
            }

            $style = $cached['style'] ?? null;

            return is_string($style) && $style !== ''
                ? ['class' => 'product-image-framed', 'style' => $style]
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function compute(string $file, int $width, int $height, string $mime): ?string
    {
        if (! extension_loaded('gd') || $width * $height > self::MAX_PIXELS) {
            return null;
        }

        $loader = match ($mime) {
            'image/jpeg' => 'imagecreatefromjpeg',
            'image/png' => 'imagecreatefrompng',
            'image/webp' => 'imagecreatefromwebp',
            'image/gif' => 'imagecreatefromgif',
            default => null,
        };

        if ($loader === null || ! function_exists($loader)) {
            return null;
        }

        $source = $loader($file);

        if (! $source instanceof GdImage) {
            return null;
        }

        $scale = min(1.0, self::SAMPLE_SIZE / max($width, $height));
        $sampleWidth = max(1, (int) round($width * $scale));
        $sampleHeight = max(1, (int) round($height * $scale));
        $sample = imagecreatetruecolor($sampleWidth, $sampleHeight);

        if (! $sample instanceof GdImage) {
            imagedestroy($source);

            return null;
        }

        $white = imagecolorallocate($sample, 255, 255, 255);
        imagefilledrectangle($sample, 0, 0, $sampleWidth - 1, $sampleHeight - 1, $white);
        imagecopyresampled($sample, $source, 0, 0, 0, 0, $sampleWidth, $sampleHeight, $width, $height);
        imagedestroy($source);

        $rowCounts = array_fill(0, $sampleHeight, 0);
        $columnCounts = array_fill(0, $sampleWidth, 0);

        for ($y = 0; $y < $sampleHeight; $y++) {
            for ($x = 0; $x < $sampleWidth; $x++) {
                $rgb = imagecolorat($sample, $x, $y);
                $red = ($rgb >> 16) & 0xFF;
                $green = ($rgb >> 8) & 0xFF;
                $blue = $rgb & 0xFF;

                if (min($red, $green, $blue) < self::BACKGROUND_THRESHOLD) {
                    $rowCounts[$y]++;
                    $columnCounts[$x]++;
                }
            }
        }

        imagedestroy($sample);

        $rowThreshold = max(2, (int) round($sampleWidth * 0.01));
        $columnThreshold = max(2, (int) round($sampleHeight * 0.01));
        $top = null;
        $bottom = null;
        $left = null;
        $right = null;

        foreach ($rowCounts as $y => $count) {
            if ($count >= $rowThreshold) {
                $top ??= $y;
                $bottom = $y;
            }
        }

        foreach ($columnCounts as $x => $count) {
            if ($count >= $columnThreshold) {
                $left ??= $x;
                $right = $x;
            }
        }

        if ($top === null || $bottom === null || $left === null || $right === null) {
            return null;
        }

        $contentWidth = $right - $left + 1;
        $contentHeight = $bottom - $top + 1;
        $area = ($contentWidth / $sampleWidth) * ($contentHeight / $sampleHeight);

        if ($area < self::MIN_CROP_AREA || $area >= self::MAX_CROP_AREA) {
            return null;
        }

        $padding = self::PADDING_RATIO * max($contentWidth, $contentHeight);
        $cropLeft = max(0.0, $left - $padding) / $sampleWidth;
        $cropRight = min((float) $sampleWidth, $right + 1 + $padding) / $sampleWidth;
        $cropTop = max(0.0, $top - $padding) / $sampleHeight;
        $cropBottom = min((float) $sampleHeight, $bottom + 1 + $padding) / $sampleHeight;
        $cropWidth = max(0.0001, $cropRight - $cropLeft);
        $cropHeight = max(0.0001, $cropBottom - $cropTop);
        $centerX = ($cropLeft + $cropRight) / 2;
        $centerY = ($cropTop + $cropBottom) / 2;
        $aspectRatio = $width / $height;

        return implode('; ', [
            '--product-image-x: '.self::percent(-$centerX),
            '--product-image-y: '.self::percent(-$centerY),
            '--product-image-origin-x: '.self::percent($centerX),
            '--product-image-origin-y: '.self::percent($centerY),
            '--product-image-clip: inset('.self::percent($cropTop).' '.self::percent(1 - $cropRight).' '.self::percent(1 - $cropBottom).' '.self::percent($cropLeft).')',
            '--product-image-width-fill: '.self::decimal(1 / $cropWidth),
            '--product-image-height-limit: '.self::decimal($aspectRatio / $cropHeight),
            '--product-image-aspect: '.self::decimal($aspectRatio),
        ]).';';
    }

    private static function percent(float $value): string
    {
        return number_format($value * 100, 3, '.', '').'%';
    }

    private static function decimal(float $value): string
    {
        return number_format($value, 6, '.', '');
    }
}
