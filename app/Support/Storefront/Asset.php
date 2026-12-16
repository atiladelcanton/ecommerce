<?php

declare(strict_types=1);

namespace App\Support\Storefront;

final class Asset
{
    public static function versioned(string $path): string
    {
        $path = ltrim($path, '/');
        $file = public_path($path);
        $hash = is_file($file) ? sha1_file($file) : false;
        $version = is_string($hash) ? substr($hash, 0, 12) : null;

        return asset($path).($version !== null ? '?v='.$version : '');
    }
}
