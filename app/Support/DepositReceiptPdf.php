<?php

namespace App\Support;

use App\Models\Deposit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class DepositReceiptPdf
{
    public static function disk(): Filesystem
    {
        return Storage::disk('local');
    }

    /** Storage path relative to the local disk (storage/app). */
    public static function path(Deposit $deposit): string
    {
        return 'receipts/'.self::safeReference($deposit).'.pdf';
    }

    /** Filename offered to the user on download / email attachment. */
    public static function filename(Deposit $deposit): string
    {
        return 'deposit-receipt-'.self::safeReference($deposit).'.pdf';
    }

    /** Render the receipt PDF (not stored). */
    public static function render(Deposit $deposit): \Barryvdh\DomPDF\PDF
    {
        $deposit->loadMissing('member');

        return Pdf::loadView('receipts.deposit', array_merge(
            ['deposit' => $deposit],
            SiteBranding::toReceiptArray(),
        ));
    }

    /** Generate and store the PDF; skips regenerating if the file already exists. */
    public static function store(Deposit $deposit): string
    {
        $path = self::path($deposit);

        if (! self::disk()->exists($path)) {
            self::disk()->put($path, self::render($deposit)->output());
        }

        return $path;
    }

    /** References like LARA/TXPGOIXN-JUL26 contain slashes — flatten for file names. */
    private static function safeReference(Deposit $deposit): string
    {
        $reference = $deposit->reference ?? $deposit->id;

        return preg_replace('/[^A-Za-z0-9\-_]+/', '-', $reference) ?? $deposit->id;
    }
}
