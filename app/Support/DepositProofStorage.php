<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DepositProofStorage
{
    public static function disk(): string
    {
        return (string) config('deposits.disk', 'deposits');
    }

    public static function maxBytes(): int
    {
        return (int) config('deposits.max_bytes', 10 * 1024 * 1024);
    }

    /**
     * @return array<string, string>
     */
    public static function allowedMimes(): array
    {
        /** @var array<string, string> $mimes */
        $mimes = config('deposits.allowed_mimes', []);

        return $mimes;
    }

    public static function buildPath(string $memberId, string $extension): string
    {
        return sprintf(
            '%s/%s.%s',
            $memberId,
            Str::uuid(),
            ltrim($extension, '.'),
        );
    }

    public static function extensionForMime(string $mime): ?string
    {
        return self::allowedMimes()[$mime] ?? null;
    }

    public static function validateUploadedFile(UploadedFile $file): void
    {
        if ($file->getSize() > self::maxBytes()) {
            throw new InvalidArgumentException('File must be 10 MB or smaller.');
        }

        if (! array_key_exists($file->getMimeType(), self::allowedMimes())) {
            throw new InvalidArgumentException('File must be PDF or image (JPEG, PNG, WebP).');
        }
    }

    public function store(string $memberId, UploadedFile $file): string
    {
        self::validateUploadedFile($file);

        $mime = $file->getMimeType();
        $extension = self::extensionForMime($mime);

        if ($extension === null) {
            throw new InvalidArgumentException('File must be PDF or image (JPEG, PNG, WebP).');
        }

        $path = self::buildPath($memberId, $extension);

        Storage::disk(self::disk())->put($path, $file->get());

        return $path;
    }
}
