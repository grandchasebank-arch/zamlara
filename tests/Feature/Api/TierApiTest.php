<?php

namespace Tests\Feature\Api;

use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TierApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tiers_list_returns_active_tiers_in_rank_order(): void
    {
        $this->seed(TierSeeder::class);

        $response = $this->getJson('/api/tiers');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Explorer')
            ->assertJsonPath('data.1.name', 'Pioneer')
            ->assertJsonPath('data.2.name', 'Vanguard')
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'label',
                        'price',
                        'rank',
                        'variant',
                    ],
                ],
            ]);
    }
}
