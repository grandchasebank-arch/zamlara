<?php

namespace Database\Seeders;

use App\Models\Tier;
use Illuminate\Database\Seeder;

class TierSeeder extends Seeder
{
    /**
     * Seed default tiers required by members.tier foreign key.
     */
    public function run(): void
    {
        $tiers = [
            [
                'name' => 'Explorer',
                'label' => 'Level 1 Applicant',
                'price' => 1500,
                'rank' => 1,
                'description' => 'Entry tier for new members.',
            ],
            [
                'name' => 'Pioneer',
                'label' => 'Level 2 Pioneer',
                'price' => 4000,
                'rank' => 2,
                'description' => 'Mid-tier membership with expanded benefits.',
            ],
            [
                'name' => 'Vanguard',
                'label' => 'Level 3 Vanguard',
                'price' => 6000,
                'rank' => 3,
                'description' => 'Top-tier membership with full portal access.',
            ],
        ];

        foreach ($tiers as $tier) {
            Tier::query()->updateOrCreate(
                ['name' => $tier['name']],
                [
                    'label' => $tier['label'],
                    'price' => $tier['price'],
                    'rank' => $tier['rank'],
                    'description' => $tier['description'],
                    'benefits' => [],
                    'is_active' => true,
                    'created_at' => Tier::query()->where('name', $tier['name'])->value('created_at') ?? now(),
                ],
            );
        }
    }
}
