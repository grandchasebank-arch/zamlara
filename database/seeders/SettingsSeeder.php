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
                'site_name' => 'Zamlara Member Portal',
                'site_tagline' => 'Deposits, upgrades, and membership in one place',
                'support_email' => 'support@zamlara.test',
                'company_name' => 'Zamlara Holdings',
                'company_address' => "100 Mission Street\nSan Francisco, CA 94105",
                'company_phone' => '+1 (555) 010-2000',
                'company_website' => 'https://zamlara.test',
                'mail_from_name' => 'Zamlara Member Portal',
                'mail_from_email' => 'noreply@zamlara.test',
                'mail_reply_to' => 'support@zamlara.test',
                'maintenance_mode' => false,
                'upgrade_enabled' => true,
            ],
        );
    }
}
