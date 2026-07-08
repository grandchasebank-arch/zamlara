<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * sessions_custom was never wired — Sanctum personal access tokens are used instead.
     *
     * @see MIGRATION_NOTES.md
     */
    public function up(): void
    {
        Schema::dropIfExists('sessions_custom');
    }

    public function down(): void
    {
        // Intentionally empty — table is not recreated (Sanctum-only auth).
    }
};
