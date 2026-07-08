<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('tier_required');
            $table->text('description')->nullable();
            $table->string('icon_url')->nullable();
            $table->boolean('allows_event_booking')->default(false);
            $table->boolean('allows_guest_pass')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('tier_required')->references('name')->on('tiers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
