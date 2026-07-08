<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // NOTE: CHECK (id = 1) singleton-row constraint isn't recreated at the DB
    // layer — enforce it in the Settings model (e.g. a `current()` accessor
    // that always firstOrCreate(['id' => 1])). See MIGRATION_NOTES.md.
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('site_name')->default('SpaceX Member Portal');
            $table->string('support_email')->nullable();
            $table->boolean('maintenance_mode')->default(false);
            $table->boolean('upgrade_enabled')->default(true);
            $table->string('logo_url')->nullable();
            $table->string('site_tagline')->nullable();
            $table->string('company_name')->nullable();
            $table->string('company_address')->nullable();
            $table->string('company_phone')->nullable();
            $table->string('company_website')->nullable();
            $table->string('mail_from_email')->nullable();
            $table->string('mail_from_name')->nullable();
            $table->string('mail_reply_to')->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
