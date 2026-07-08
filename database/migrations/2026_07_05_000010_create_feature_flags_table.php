<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('label');
            $table->text('description')->nullable();
            $table->enum('category', ['PAYMENT', 'DASHBOARD', 'ADMIN']);
            $table->boolean('enabled')->default(false);
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_flags');
    }
};
