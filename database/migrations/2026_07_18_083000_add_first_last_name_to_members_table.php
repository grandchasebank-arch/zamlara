<?php

use App\Support\MemberName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
        });

        DB::table('members')->orderBy('id')->each(function (object $row): void {
            $parts = MemberName::split((string) $row->name);

            DB::table('members')->where('id', $row->id)->update([
                'first_name' => $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
                'last_name' => $parts['last_name'],
                'name' => MemberName::join(
                    $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
                    $parts['last_name'],
                ),
            ]);
        });

        // Skip ->change() to NOT NULL: doctrine/dbal is not installed.
        // first_name stays nullable in DB; forms/models validate required later.
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name']);
        });
    }
};
