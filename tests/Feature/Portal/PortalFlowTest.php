<?php

namespace Tests\Feature\Portal;

use App\Models\AppNotification;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\UpgradeRequest;
use Database\Seeders\AdminSeeder;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Item 55 — full portal smoke: seed → register → portal flow.
 */
class PortalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            TierSeeder::class,
            SettingsSeeder::class,
            FeatureFlagSeeder::class,
            BadgeSeeder::class,
            AdminSeeder::class,
        ]);

        Storage::fake('payment_receipts');
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => true]);
    }

    public function test_register_and_full_portal_flow(): void
    {
        $this->get('/register')->assertOk();

        $this->post('/register', [
            'name' => 'Portal Flow User',
            'email' => 'flow@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $member = Member::query()->where('email', 'flow@example.com')->first();
        $this->assertNotNull($member);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('portal/dashboard')->has('upgradeRequests'));

        $this->get('/profile')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('portal/profile'));

        $this->patch('/profile', [
            'first_name' => 'Portal',
            'last_name' => 'Flow User',
            'title' => 'Analyst',
            'location' => 'Austin, TX',
        ])->assertRedirect(route('portal.profile'));

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'first_name' => 'Portal',
            'last_name' => 'Flow User',
            'name' => 'Portal Flow User',
            'location' => 'Austin, TX',
        ]);

        $this->get('/upgrades')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('portal/upgrades')->has('availableTiers'));

        $this->post('/upgrades', ['to_tier' => 'Pioneer'])
            ->assertRedirect(route('portal.upgrades'));

        $upgradeRequest = UpgradeRequest::query()->where('member_id', $member->id)->first();
        $this->assertNotNull($upgradeRequest);

        $this->get('/receipts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('portal/receipts')->has('uploadableRequests'));

        $this->post('/receipts', [
            'upgrade_request_id' => $upgradeRequest->id,
            'file' => UploadedFile::fake()->image('receipt.jpg'),
            'amount_claimed' => 2000,
            'member_note' => 'Smoke test payment',
        ])->assertRedirect(route('portal.receipts'));

        AppNotification::query()->create([
            'member_id' => $member->id,
            'type' => 'system',
            'title' => 'Smoke',
            'message' => 'Test notification',
            'read' => false,
            'created_at' => now(),
        ]);

        $notification = AppNotification::query()->where('member_id', $member->id)->first();

        $this->get('/notifications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('portal/notifications')->has('notifications'));

        $this->patch("/notifications/{$notification->id}")
            ->assertRedirect(route('portal.notifications'));

        $this->patch('/notifications/read-all')
            ->assertRedirect(route('portal.notifications'));
    }
}
