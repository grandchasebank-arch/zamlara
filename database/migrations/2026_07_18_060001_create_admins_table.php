<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('type')->default('Admin');
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        if (Schema::hasColumn('users', 'is_admin')) {
            $staff = DB::table('users')->where('is_admin', true)->get();

            foreach ($staff as $user) {
                $exists = DB::table('admins')->where('email', $user->email)->exists();

                if ($exists) {
                    continue;
                }

                DB::table('admins')->insert([
                    'name' => $user->name,
                    'email' => $user->email,
                    'password' => $user->password,
                    'type' => 'Admin',
                    'status' => 'active',
                    'remember_token' => $user->remember_token,
                    'created_at' => $user->created_at ?? now(),
                    'updated_at' => $user->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
