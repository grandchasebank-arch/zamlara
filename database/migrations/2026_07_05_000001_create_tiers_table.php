<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->string('label');
            $table->decimal('price', 12, 2);
            $table->text('description')->nullable();
            // NOTE: MySQL JSON columns can't take a plain string default pre-8.0.13-safely.
            // Default '[]' is applied at the Eloquent model level (see MIGRATION_NOTES.md).
            $table->json('benefits')->nullable();
            $table->integer('rank')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiers');
    }
};
