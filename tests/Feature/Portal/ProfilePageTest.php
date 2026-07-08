<?php

namespace Tests\Feature\Portal;

use App\Models\Member;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
    }

    public function test_profile_page_renders_for_member(): void
    {
        [$user] = $this->createPortalUser();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('portal/profile')->has('member'));
    }

    public function test_member_can_update_profile(): void
    {
        [$user, $member] = $this->createPortalUser();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Updated Name',
                'title' => 'Engineer',
                'location' => 'Texas',
                'avatar_url' => null,
            ])
            ->assertRedirect(route('portal.profile'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'name' => 'Updated Name',
            'title' => 'Engineer',
            'location' => 'Texas',
        ]);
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
