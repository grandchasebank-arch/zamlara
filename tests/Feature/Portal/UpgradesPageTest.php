<?php

namespace Tests\Feature\Portal;

use App\Enums\UpgradeRequestStatus;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpgradesPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
    }

    public function test_upgrades_page_renders_with_available_tiers(): void
    {
        [$user] = $this->createPortalUser();

        $this->actingAs($user)
            ->get('/upgrades')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/upgrades')
                ->where('upgradeEnabled', true)
                ->has('availableTiers', 2)
                ->has('upgradeRequests')
            );
    }

    public function test_member_can_submit_and_cancel_upgrade_request(): void
    {
        [$user, $member] = $this->createPortalUser();

        $this->actingAs($user)
            ->post('/upgrades', ['to_tier' => 'Pioneer'])
            ->assertRedirect(route('portal.upgrades'))
            ->assertSessionHas('success');

        $request = UpgradeRequest::query()->where('member_id', $member->id)->first();
        $this->assertNotNull($request);
        $this->assertSame(UpgradeRequestStatus::AwaitingPayment, $request->status);

        $this->actingAs($user)
            ->delete("/upgrades/{$request->id}")
            ->assertRedirect(route('portal.upgrades'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('upgrade_requests', ['id' => $request->id]);
    }

    /**
     * @return array{0: User, 1: Member}
     */
    private function createPortalUser(): array
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        return [$user, $member];
    }
}
