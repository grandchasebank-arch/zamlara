<?php

namespace Tests\Feature\Settings;

use App\Enums\AccountCloseRequestStatus;
use App\Models\AccountCloseRequest;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountCloseRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
    }

    public function test_password_page_exposes_close_request_when_flag_enabled(): void
    {
        [$user] = $this->memberUser();

        FeatureFlag::query()->where('key', 'account_close_request')->update(['enabled' => true]);

        $this->actingAs($user)
            ->get('/settings/password')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/password')
                ->where('accountCloseRequest.enabled', true)
                ->where('accountCloseRequest.pending', false)
            );
    }

    public function test_password_page_hides_close_request_when_flag_disabled(): void
    {
        [$user] = $this->memberUser();

        FeatureFlag::query()->where('key', 'account_close_request')->update(['enabled' => false]);

        $this->actingAs($user)
            ->get('/settings/password')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('accountCloseRequest.enabled', false)
            );
    }

    public function test_member_can_submit_close_request_with_note(): void
    {
        [$user, $member] = $this->memberUser();

        FeatureFlag::query()->where('key', 'account_close_request')->update(['enabled' => true]);

        $this->actingAs($user)
            ->from('/settings/password')
            ->post('/settings/account-close-request', [
                'note' => 'I am leaving the platform and need my account closed.',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('account_close_requests', [
            'member_id' => $member->id,
            'status' => AccountCloseRequestStatus::Pending->value,
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'member_id' => $member->id,
            'title' => 'Close account request sent',
        ]);
    }

    public function test_close_request_is_blocked_when_flag_disabled(): void
    {
        [$user] = $this->memberUser();

        FeatureFlag::query()->where('key', 'account_close_request')->update(['enabled' => false]);

        $this->actingAs($user)
            ->from('/settings/password')
            ->post('/settings/account-close-request', [
                'note' => 'I am leaving the platform and need my account closed.',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('portal');

        $this->assertDatabaseCount('account_close_requests', 0);
    }

    public function test_duplicate_pending_close_request_is_rejected(): void
    {
        [$user, $member] = $this->memberUser();

        FeatureFlag::query()->where('key', 'account_close_request')->update(['enabled' => true]);

        AccountCloseRequest::query()->create([
            'member_id' => $member->id,
            'note' => 'Already submitted once before.',
            'status' => AccountCloseRequestStatus::Pending,
        ]);

        $this->actingAs($user)
            ->from('/settings/password')
            ->post('/settings/account-close-request', [
                'note' => 'Trying to submit a second request now.',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('portal');

        $this->assertDatabaseCount('account_close_requests', 1);
    }

    public function test_profile_destroy_route_is_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertMethodNotAllowed();

        $this->assertNotNull($user->fresh());
    }

    /**
     * @return array{0: User, 1: Member}
     */
    private function memberUser(): array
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
