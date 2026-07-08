<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_feature_overrides', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id');
            $table->string('flag_key');
            $table->boolean('enabled');
            $table->uuid('set_by')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('member_id')->references('id')->on('members');
            $table->foreign('flag_key')->references('key')->on('feature_flags');
            $table->foreign('set_by')->references('id')->on('members');
            $table->unique(['member_id', 'flag_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_feature_overrides');
    }
};
