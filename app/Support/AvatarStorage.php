<?php

namespace App\Support;

class AvatarStorage
{
    /**
     * Normalize any avatar value to what we persist: a disk path, external URL, or null.
     */
    public static function normalizeStoredPath(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            $path = parse_url($value, PHP_URL_PATH);

            if (is_string($path) && str_starts_with($path, '/storage/')) {
                return ltrim(substr($path, strlen('/storage/')), '/');
            }

            return $value;
        }

        if (str_starts_with($value, '/storage/')) {
            return ltrim(substr($value, strlen('/storage/')), '/');
        }

        return ltrim($value, '/');
    }

    /**
     * Browser-safe URL for a stored avatar (same-origin relative path for disk files).
     */
    public static function publicUrl(?string $stored): ?string
    {
        if (blank($stored)) {
            return null;
        }

        if (str_starts_with($stored, 'http://') || str_starts_with($stored, 'https://')) {
            $path = parse_url($stored, PHP_URL_PATH);

            if (is_string($path) && str_starts_with($path, '/storage/')) {
                return $path;
            }

            return $stored;
        }

        $path = self::normalizeStoredPath($stored);

        return $path !== null ? '/storage/'.$path : null;
    }
}
