<?php

namespace App\Support;

final class Media
{
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'brand/')) {
            return asset($path);
        }

        return asset('media/'.ltrim($path, '/'));
    }
}
