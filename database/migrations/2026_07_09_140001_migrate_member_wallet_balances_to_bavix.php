<?php

use App\Models\Member;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('members', 'wallet_balance')) {
            return;
        }

        Member::query()
            ->where('wallet_balance', '>', 0)
            ->orderBy('id')
            ->each(function (Member $member): void {
                $legacyBalance = (float) DB::table('members')
                    ->where('id', $member->id)
                    ->value('wallet_balance');

                if ($legacyBalance <= 0 || $member->balanceFloatNum > 0) {
                    return;
                }

                $member->depositFloat($legacyBalance, [
                    'source' => 'legacy_wallet_balance_migration',
                    'member_id' => $member->id,
                ]);
            });
    }

    public function down(): void
    {
        // Irreversible: legacy balances were moved into bavix wallet transactions.
    }
};
