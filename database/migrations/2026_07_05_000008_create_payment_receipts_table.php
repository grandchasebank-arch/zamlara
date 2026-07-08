<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('upgrade_request_id');
            $table->uuid('member_id');
            $table->string('file_url');
            // CHECK (file_type IN ('pdf','image')) -> MySQL enum
            $table->enum('file_type', ['pdf', 'image']);
            // CHECK (amount_claimed > 0) -> enforced in Form Request validation,
            // not at the DB layer (see MIGRATION_NOTES.md)
            $table->decimal('amount_claimed', 12, 2);
            $table->text('member_note')->nullable();
            $table->enum('status', ['PENDING_REVIEW', 'ACCEPTED', 'REJECTED'])->default('PENDING_REVIEW');
            $table->text('admin_note')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->uuid('reviewed_by')->nullable();

            $table->foreign('upgrade_request_id')->references('id')->on('upgrade_requests');
            $table->foreign('member_id')->references('id')->on('members');
            $table->foreign('reviewed_by')->references('id')->on('members');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
    }
};
