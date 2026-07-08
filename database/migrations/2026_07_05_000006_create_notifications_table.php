<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // NOTE: named `app_notifications` rather than `notifications` because
    // Laravel's own notification system (php artisan notifications:table)
    // expects a `notifications` table with a different schema
    // (notifiable_type/notifiable_id polymorphic columns). Since your app's
    // notifications are member-only, we avoid the name collision entirely.
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id');
            $table->string('type');
            $table->string('title');
            $table->text('message');
            $table->boolean('read')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('member_id')->references('id')->on('members');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
