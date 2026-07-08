<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upgrade_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id');
            $table->uuid('reviewed_by')->nullable();
            $table->string('from_tier');
            $table->string('to_tier');
            $table->string('status')->default('PENDING');
            $table->string('payment_reference')->nullable();
            $table->boolean('payment_verified')->default(false);
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('member_id')->references('id')->on('members');
            $table->foreign('reviewed_by')->references('id')->on('members');
            $table->foreign('from_tier')->references('name')->on('tiers');
            $table->foreign('to_tier')->references('name')->on('tiers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upgrade_requests');
    }
};
