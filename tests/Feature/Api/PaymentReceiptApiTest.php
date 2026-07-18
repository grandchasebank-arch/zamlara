<?php

namespace Tests\Feature\Api;

use App\Enums\UpgradeRequestStatus;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentReceiptApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class]);
        Storage::fake('payment_receipts');
    }

    public function test_member_can_upload_receipt_for_own_upgrade_request(): void
    {
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => true]);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $upgradeRequest = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/upgrade-requests/{$upgradeRequest->id}/receipts", [
            'file' => UploadedFile::fake()->image('receipt.jpg'),
            'amount_claimed' => 1500,
            'member_note' => 'First payment',
        ]);

        $response
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'amount_claimed' => '1500.00',
                    'status' => 'PENDING_REVIEW',
                ],
            ]);

        $this->assertDatabaseHas('payment_receipts', [
            'upgrade_request_id' => $upgradeRequest->id,
            'member_id' => $member->id,
        ]);

        $this->assertSame(
            UpgradeRequestStatus::UnderReview,
            $upgradeRequest->fresh()->status,
        );

        Storage::disk('payment_receipts')->assertExists($response->json('data.file_url'));
    }

    public function test_receipt_upload_requires_feature_flag(): void
    {
        FeatureFlag::query()->where('key', 'receipt_upload')->update(['enabled' => false]);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $upgradeRequest = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/upgrade-requests/{$upgradeRequest->id}/receipts", [
            'file' => UploadedFile::fake()->image('receipt.jpg'),
            'amount_claimed' => 1500,
        ])
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'code' => 'FORBIDDEN',
            ]);
    }
}
