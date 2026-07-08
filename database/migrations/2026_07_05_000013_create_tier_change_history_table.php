<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tier_change_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id');
            $table->uuid('changed_by')->nullable();
            $table->string('previous_tier');
            $table->string('new_tier');
            $table->timestamp('changed_at')->useCurrent();

            $table->foreign('member_id')->references('id')->on('members');
            $table->foreign('changed_by')->references('id')->on('members');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tier_change_history');
    }
};
