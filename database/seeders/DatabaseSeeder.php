<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            TierSeeder::class,
            SettingsSeeder::class,
            FeatureFlagSeeder::class,
            BadgeSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
