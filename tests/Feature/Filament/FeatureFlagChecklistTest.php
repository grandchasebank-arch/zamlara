<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\FeatureFlags\Pages\EditFeatureFlag;
use App\Filament\Resources\FeatureFlags\RelationManagers\MemberOverridesRelationManager;
use App\Models\Admin;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\MemberFeatureOverride;
use App\Models\User;
use App\Services\FeatureFlagService;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Section 4 of TESTING_CHECKLIST.md — feature flags.
 */
class FeatureFlagChecklistTest extends TestCase
{
    use RefreshDatabase;

    private FeatureFlagService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
        $this->service = new FeatureFlagService;
    }

    public function test_clearing_member_override_restores_global_flag_value(): void
    {
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => false]);

        $member = Member::query()->create([
            'email' => 'member@example.com',
            'name' => 'Member User',
            'tier' => 'Explorer',
        ]);

        MemberFeatureOverride::query()->create([
            'member_id' => $member->id,
            'flag_key' => 'receipt_upload',
            'enabled' => true,
            'created_at' => now(),
        ]);

        $this->assertTrue($this->service->isEnabled('receipt_upload', $member));

        MemberFeatureOverride::query()
            ->where('member_id', $member->id)
            ->where('flag_key', 'receipt_upload')
            ->delete();

        $this->assertFalse($this->service->isEnabled('receipt_upload', $member));
    }

    public function test_filament_can_create_member_override_via_relation_manager(): void
    {
        $adminUser = User::factory()->create();
        $staff = Admin::factory()->create([
            'email' => $adminUser->email,
            'name' => $adminUser->name,
        ]);
        $adminMember = Member::query()->create([
            'user_id' => $adminUser->id,
            'email' => $adminUser->email,
            'name' => $adminUser->name,
            'tier' => 'Explorer',
        ]);

        $target = Member::query()->create([
            'email' => 'target@example.com',
            'name' => 'Target Member',
            'tier' => 'Explorer',
        ]);

        $flag = FeatureFlag::query()->where('key', 'receipt_upload')->firstOrFail();

        $this->actingAs($staff, 'admin');
        $this->actingAs($adminUser);

        Livewire::test(MemberOverridesRelationManager::class, [
            'ownerRecord' => $flag,
            'pageClass' => EditFeatureFlag::class,
        ])
            ->callTableAction('create', data: [
                'member_id' => $target->id,
                'enabled' => true,
                'note' => 'Filament override',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('member_feature_overrides', [
            'member_id' => $target->id,
            'flag_key' => 'receipt_upload',
            'enabled' => true,
            'set_by' => $adminMember->id,
            'note' => 'Filament override',
        ]);

        $this->assertTrue($this->service->isEnabled('receipt_upload', $target));
    }
}
