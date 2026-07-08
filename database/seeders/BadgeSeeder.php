<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            [
                'id' => '00000000-0000-0000-0000-000000000001',
                'name' => 'Explorer Badge',
                'tier_required' => 'Explorer',
                'description' => 'Entry-level digital credentials for mission observers.',
                'icon_url' => 'https://cdn.example.com/badges/explorer.svg',
                'allows_event_booking' => false,
                'allows_guest_pass' => false,
            ],
            [
                'id' => '00000000-0000-0000-0000-000000000002',
                'name' => 'Pioneer Badge',
                'tier_required' => 'Pioneer',
                'description' => 'Advanced operational badge with VIP event access.',
                'icon_url' => 'https://cdn.example.com/badges/pioneer.svg',
                'allows_event_booking' => true,
                'allows_guest_pass' => false,
            ],
            [
                'id' => '00000000-0000-0000-0000-000000000003',
                'name' => 'Vanguard Badge',
                'tier_required' => 'Vanguard',
                'description' => 'Inner-circle credential with full Starbase access.',
                'icon_url' => 'https://cdn.example.com/badges/vanguard.svg',
                'allows_event_booking' => true,
                'allows_guest_pass' => true,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::query()->updateOrCreate(
                ['id' => $badge['id']],
                $badge,
            );
        }
    }
}
