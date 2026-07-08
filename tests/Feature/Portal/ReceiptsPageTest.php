<?php

namespace Tests\Feature\Portal;

use App\Enums\UpgradeRequestStatus;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReceiptsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
        Storage::fake('payment_receipts');
    }

    public function test_receipts_page_renders_with_uploadable_requests(): void
    {
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => true]);

        [$user, $member] = $this->createPortalUser();

        UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::AwaitingPayment,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $this->actingAs($user)
            ->get('/receipts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/receipts')
                ->where('receiptUploadEnabled', true)
                ->has('uploadableRequests', 1)
                ->has('receipts')
            );
    }

    public function test_member_can_upload_receipt_via_portal(): void
    {
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => true]);

        [$user, $member] = $this->createPortalUser();

        $upgradeRequest = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::AwaitingPayment,
            'total_amount' => 4000,
            'amount_paid' => 0,
        ]);

        $this->actingAs($user)
            ->post('/receipts', [
                'upgrade_request_id' => $upgradeRequest->id,
                'file' => UploadedFile::fake()->image('receipt.jpg'),
                'amount_claimed' => 1500,
                'member_note' => 'First payment',
            ])
            ->assertRedirect(route('portal.receipts'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('payment_receipts', [
            'upgrade_request_id' => $upgradeRequest->id,
            'member_id' => $member->id,
            'amount_claimed' => '1500.00',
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
