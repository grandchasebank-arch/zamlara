<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->uuid('badge_id')->nullable();
            $table->string('email')->unique();
            $table->string('name');
            $table->string('tier')->default('Explorer');
            $table->string('status')->default('INACTIVE');
            $table->string('role')->default('member');
            $table->string('clearance')->default('INTERNAL');
            $table->string('title')->nullable();
            $table->string('location')->nullable();
            $table->date('member_since')->nullable();
            $table->string('avatar_url')->nullable();
            $table->string('display_level')->default('Level 1 Applicant');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('badge_id')->references('id')->on('badges');
            $table->foreign('tier')->references('name')->on('tiers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
