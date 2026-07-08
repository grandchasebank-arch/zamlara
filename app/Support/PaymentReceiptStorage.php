<?php

namespace App\Support;

use App\Enums\PaymentReceiptFileType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PaymentReceiptStorage
{
    public static function disk(): string
    {
        return (string) config('payment_receipts.disk', 'payment_receipts');
    }

    public static function maxBytes(): int
    {
        return (int) config('payment_receipts.max_bytes', 10 * 1024 * 1024);
    }

    /**
     * @return array<string, string>
     */
    public static function allowedMimes(): array
    {
        /** @var array<string, string> $mimes */
        $mimes = config('payment_receipts.allowed_mimes', []);

        return $mimes;
    }

    public static function buildPath(string $memberId, string $requestId, string $extension): string
    {
        return sprintf(
            '%s/%s/%s.%s',
            $memberId,
            $requestId,
            Str::uuid(),
            ltrim($extension, '.'),
        );
    }

    public static function mimeToFileType(string $mime): ?PaymentReceiptFileType
    {
        return match ($mime) {
            'application/pdf' => PaymentReceiptFileType::Pdf,
            'image/jpeg', 'image/png', 'image/webp' => PaymentReceiptFileType::Image,
            default => null,
        };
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

        if (self::mimeToFileType($file->getMimeType()) === null) {
            throw new InvalidArgumentException('File must be PDF or image (JPEG, PNG, WebP).');
        }
    }

    public function store(string $memberId, string $requestId, UploadedFile $file): string
    {
        self::validateUploadedFile($file);

        $mime = $file->getMimeType();
        $extension = self::extensionForMime($mime);

        if ($extension === null) {
            throw new InvalidArgumentException('File must be PDF or image (JPEG, PNG, WebP).');
        }

        $path = self::buildPath($memberId, $requestId, $extension);

        Storage::disk(self::disk())->put($path, $file->get());

        return $path;
    }
}
