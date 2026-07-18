<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id');
            $table->decimal('amount', 12, 2);
            $table->string('method');
            $table->string('proof_path');
            $table->string('reference')->nullable();
            $table->string('status')->default('pending');
            $table->text('admin_note')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->uuid('open_slot')->nullable();
            $table->timestamps();

            $table->foreign('member_id')->references('id')->on('members');
            $table->foreign('reviewed_by')->references('id')->on('members');
            $table->unique('open_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
