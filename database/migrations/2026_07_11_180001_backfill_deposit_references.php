<?php

use App\Support\DepositReference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('deposits')
            ->whereNull('reference')
            ->orWhere('reference', '')
            ->orderBy('id')
            ->each(function (object $deposit): void {
                DB::table('deposits')
                    ->where('id', $deposit->id)
                    ->update([
                        'reference' => DepositReference::generate(),
                    ]);
            });
    }

    public function down(): void
    {
        // Irreversible data backfill.
    }
};
