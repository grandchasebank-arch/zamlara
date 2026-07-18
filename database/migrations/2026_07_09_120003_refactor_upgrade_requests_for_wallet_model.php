<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('upgrade_requests', function (Blueprint $table) {
            $table->decimal('funded_amount', 12, 2)->default(0)->after('status');
            $table->boolean('fully_funded')->default(false)->after('funded_amount');
        });

        DB::table('upgrade_requests')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $mappedStatus = match ($row->status) {
                    'APPROVED' => 'APPROVED',
                    'REJECTED' => 'REJECTED',
                    default => 'UNDER_REVIEW',
                };

                DB::table('upgrade_requests')
                    ->where('id', $row->id)
                    ->update([
                        'status' => $mappedStatus,
                        'funded_amount' => $row->amount_paid ?? 0,
                        'fully_funded' => (float) ($row->amount_paid ?? 0) >= (float) ($row->total_amount ?? 0)
                            && (float) ($row->total_amount ?? 0) > 0,
                    ]);
            }
        }, 'id');

        Schema::table('upgrade_requests', function (Blueprint $table) {
            $table->dropColumn([
                'payment_reference',
                'payment_verified',
                'total_amount',
                'amount_paid',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('upgrade_requests', function (Blueprint $table) {
            $table->string('payment_reference')->nullable();
            $table->boolean('payment_verified')->default(false);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
        });

        Schema::table('upgrade_requests', function (Blueprint $table) {
            $table->dropColumn(['funded_amount', 'fully_funded']);
        });
    }
};
