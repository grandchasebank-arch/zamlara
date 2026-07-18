<?php

namespace Tests\Feature\Filament;

use App\Enums\MemberClearance;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Filament\Resources\Badges\Pages\CreateBadge;
use App\Filament\Resources\Badges\Pages\EditBadge;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\Pages\EditMember;
use App\Filament\Resources\Tiers\Pages\CreateTier;
use App\Filament\Resources\Tiers\Pages\EditTier;
use App\Models\Admin;
use App\Models\Badge;
use App\Models\Member;
use App\Models\Tier;
use App\Models\User;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Section 2 of TESTING_CHECKLIST.md — Filament CRUD.
 */
class FilamentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    private function filamentAdmin(): Admin
    {
        return Admin::factory()->create();
    }

    public function test_tier_create_edit_and_delete_when_unreferenced(): void
    {
        $admin = $this->filamentAdmin();
        $this->actingAs($admin);

        Livewire::test(CreateTier::class)
            ->fillForm([
                'name' => 'TestTier',
                'label' => 'Test Label',
                'price' => 2500,
                'rank' => 4,
                'benefits' => ['Benefit A'],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $tier = Tier::query()->where('name', 'TestTier')->first();
        $this->assertNotNull($tier);
        $this->assertSame('Test Label', $tier->label);

        Livewire::test(EditTier::class, ['record' => $tier->getRouteKey()])
            ->fillForm([
                'label' => 'Updated Label',
                'price' => 3000,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tiers', [
            'name' => 'TestTier',
            'label' => 'Updated Label',
            'price' => '3000.00',
        ]);

        Livewire::test(EditTier::class, ['record' => $tier->fresh()->getRouteKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('tiers', ['name' => 'TestTier']);
    }

    public function test_tier_delete_is_blocked_when_members_reference_it(): void
    {
        $admin = $this->filamentAdmin();
        $this->actingAs($admin);

        $tier = Tier::query()->where('name', 'Explorer')->firstOrFail();

        $holderParts = \App\Support\MemberName::split('Tier Holder');
        Member::query()->create([
            'email' => 'holder@example.com',
            'first_name' => $holderParts['first_name'],
            'last_name' => $holderParts['last_name'],
            'name' => \App\Support\MemberName::join($holderParts['first_name'], $holderParts['last_name']),
            'tier' => $tier->name,
        ]);

        Livewire::test(EditTier::class, ['record' => $tier->getRouteKey()])
            ->callAction('delete')
            ->assertNotified();

        $this->assertDatabaseHas('tiers', ['name' => 'Explorer']);
    }

    public function test_badge_create_edit_and_delete_when_unassigned(): void
    {
        $admin = $this->filamentAdmin();
        $this->actingAs($admin);

        Livewire::test(CreateBadge::class)
            ->fillForm([
                'name' => 'Test Badge',
                'tier_required' => 'Explorer',
                'description' => 'A test badge',
                'allows_event_booking' => true,
                'allows_guest_pass' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $badge = Badge::query()->where('name', 'Test Badge')->first();
        $this->assertNotNull($badge);

        Livewire::test(EditBadge::class, ['record' => $badge->getRouteKey()])
            ->fillForm([
                'description' => 'Updated description',
                'allows_guest_pass' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('badges', [
            'name' => 'Test Badge',
            'description' => 'Updated description',
            'allows_guest_pass' => true,
        ]);

        Livewire::test(EditBadge::class, ['record' => $badge->fresh()->getRouteKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('badges', ['name' => 'Test Badge']);
    }

    public function test_badge_delete_is_blocked_when_assigned_to_members(): void
    {
        $admin = $this->filamentAdmin();
        $this->actingAs($admin);

        $badge = Badge::query()->create([
            'name' => 'Assigned Badge',
            'tier_required' => 'Explorer',
            'allows_event_booking' => false,
            'allows_guest_pass' => false,
            'created_at' => now(),
        ]);

        $badgedParts = \App\Support\MemberName::split('Badged Member');
        Member::query()->create([
            'email' => 'badged@example.com',
            'first_name' => $badgedParts['first_name'],
            'last_name' => $badgedParts['last_name'],
            'name' => \App\Support\MemberName::join($badgedParts['first_name'], $badgedParts['last_name']),
            'tier' => 'Explorer',
            'badge_id' => $badge->id,
        ]);

        Livewire::test(EditBadge::class, ['record' => $badge->getRouteKey()])
            ->callAction('delete')
            ->assertNotified();

        $this->assertDatabaseHas('badges', ['name' => 'Assigned Badge']);
    }

    public function test_member_create_edit_delete_and_display_level_updates_on_tier_change(): void
    {
        $admin = $this->filamentAdmin();
        $linkedUser = User::factory()->create([
            'email' => 'member-user@example.com',
            'name' => 'Member User',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateMember::class)
            ->fillForm([
                'user_id' => $linkedUser->id,
                'email' => 'member-user@example.com',
                'first_name' => 'Member',
                'last_name' => 'User',
                'tier' => 'Explorer',
                'status' => MemberStatus::Active,
                'clearance' => MemberClearance::Internal,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $member = Member::query()->where('email', 'member-user@example.com')->first();
        $this->assertNotNull($member);
        $this->assertSame('Member User', $member->name);
        $this->assertSame('Member', $member->first_name);
        $this->assertSame('User', $member->last_name);
        $this->assertSame('Level 1 Applicant', $member->display_level);
        $this->assertSame(MemberRole::Member, $member->role);

        Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
            ->fillForm([
                'tier' => 'Pioneer',
                'status' => MemberStatus::Active,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $member->refresh();
        $this->assertSame('Pioneer', $member->tier);
        $this->assertSame(MemberRole::Member, $member->role);
        $this->assertSame('Level 2 Pioneer', $member->display_level);

        Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('members', ['email' => 'member-user@example.com']);
    }
}
