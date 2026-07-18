<?php

namespace Tests\Feature\Api;

use App\Enums\MemberRole;
use App\Models\Admin;
use App\Models\Member;
use App\Models\ProfitDistribution;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfitDistributionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_member_can_list_own_profit_distributions(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $other = Member::query()->create([
            'email' => 'other@example.com',
            'name' => 'Other',
            'tier' => 'Explorer',
        ]);

        ProfitDistribution::query()->create([
            'member_id' => $member->id,
            'amount' => 250,
            'period_month' => '2026-06-01',
            'tier_at_time' => 'Explorer',
            'status' => 'PAID',
            'created_at' => now(),
        ]);

        ProfitDistribution::query()->create([
            'member_id' => $other->id,
            'amount' => 999,
            'period_month' => '2026-06-01',
            'tier_at_time' => 'Explorer',
            'status' => 'PAID',
            'created_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/profit-distributions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.amount', '250.00');
    }

    public function test_admin_can_list_all_profit_distributions(): void
    {
        $adminUser = User::factory()->create();
        Admin::factory()->create(['email' => $adminUser->email, 'name' => $adminUser->name]);
        Member::query()->create([
            'user_id' => $adminUser->id,
            'email' => $adminUser->email,
            'name' => $adminUser->name,
            'tier' => 'Explorer',
            'role' => MemberRole::Admin,
        ]);

        $member = Member::query()->create([
            'email' => 'member@example.com',
            'name' => 'Member',
            'tier' => 'Explorer',
        ]);

        ProfitDistribution::query()->create([
            'member_id' => $member->id,
            'amount' => 100,
            'period_month' => '2026-05-01',
            'tier_at_time' => 'Explorer',
            'status' => 'PENDING',
            'created_at' => now(),
        ]);

        ProfitDistribution::query()->create([
            'member_id' => $member->id,
            'amount' => 200,
            'period_month' => '2026-06-01',
            'tier_at_time' => 'Explorer',
            'status' => 'PAID',
            'created_at' => now(),
        ]);

        Sanctum::actingAs($adminUser);

        $this->getJson('/api/admin/profit-distributions')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
