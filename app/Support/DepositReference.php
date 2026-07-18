<?php

namespace App\Support;

use Illuminate\Support\Str;

class DepositReference
{
    /**
     * GrandBank-style reference: PREFIX/XXXXXXXX-MONY
     */
    public static function generate(?string $appName = null): string
    {
        $raw = preg_replace('/[^A-Za-z]/', '', (string) ($appName ?? config('app.name', 'Zamlara'))) ?: 'ZAML';
        $prefix = strtoupper(substr($raw, 0, 4));
        $code = strtoupper(Str::random(8));
        $stamp = strtoupper(now()->format('My'));

        return "{$prefix}/{$code}-{$stamp}";
    }
}
