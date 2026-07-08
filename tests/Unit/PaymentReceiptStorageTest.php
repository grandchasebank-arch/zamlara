<?php

namespace Tests\Unit;

use App\Support\PaymentReceiptStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentReceiptStorageTest extends TestCase
{
    public function test_payment_receipt_disk_is_private(): void
    {
        $disk = config('filesystems.disks.payment_receipts');

        $this->assertSame(storage_path('app/private/payment-receipts'), $disk['root']);
        $this->assertSame('private', $disk['visibility']);
        $this->assertArrayNotHasKey('url', $disk);
    }

    public function test_build_path_matches_member_request_uuid_pattern(): void
    {
        $path = PaymentReceiptStorage::buildPath(
            'member-uuid',
            'request-uuid',
            'pdf',
        );

        $this->assertMatchesRegularExpression(
            '/^member-uuid\/request-uuid\/[0-9a-f-]{36}\.pdf$/',
            $path,
        );
    }

    public function test_store_saves_file_on_private_disk(): void
    {
        Storage::fake(PaymentReceiptStorage::disk());

        $file = UploadedFile::fake()->image('receipt.jpg');

        $path = (new PaymentReceiptStorage)->store(
            'member-uuid',
            'request-uuid',
            $file,
        );

        $this->assertMatchesRegularExpression(
            '/^member-uuid\/request-uuid\/[0-9a-f-]{36}\.jpg$/',
            $path,
        );

        Storage::disk(PaymentReceiptStorage::disk())->assertExists($path);
    }

    public function test_store_rejects_files_over_ten_megabytes(): void
    {
        Storage::fake(PaymentReceiptStorage::disk());

        $file = UploadedFile::fake()->create('receipt.pdf', PaymentReceiptStorage::maxBytes() + 1, 'application/pdf');

        $this->expectExceptionMessage('File must be 10 MB or smaller.');

        (new PaymentReceiptStorage)->store('member-uuid', 'request-uuid', $file);
    }

    public function test_store_rejects_unsupported_mime_types(): void
    {
        Storage::fake(PaymentReceiptStorage::disk());

        $file = UploadedFile::fake()->create('receipt.gif', 100, 'image/gif');

        $this->expectExceptionMessage('File must be PDF or image (JPEG, PNG, WebP).');

        (new PaymentReceiptStorage)->store('member-uuid', 'request-uuid', $file);
    }

    public function test_allowed_mime_types_map_to_pdf_and_images(): void
    {
        $this->assertSame('pdf', PaymentReceiptStorage::extensionForMime('application/pdf'));
        $this->assertSame('jpg', PaymentReceiptStorage::extensionForMime('image/jpeg'));
        $this->assertSame('png', PaymentReceiptStorage::extensionForMime('image/png'));
        $this->assertSame('webp', PaymentReceiptStorage::extensionForMime('image/webp'));
        $this->assertNull(PaymentReceiptStorage::extensionForMime('image/gif'));
    }
}
