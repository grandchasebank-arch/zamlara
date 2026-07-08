<?php

namespace Database\Seeders;

use App\Models\Settings;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        Settings::query()->updateOrCreate(
            ['id' => 1],
            [
                'site_name' => 'SpaceX Member Portal',
                'support_email' => 'support@spacex.hq',
                'maintenance_mode' => false,
                'upgrade_enabled' => true,
            ],
        );
    }
}
