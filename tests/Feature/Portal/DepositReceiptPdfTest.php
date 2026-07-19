<?php

namespace Tests\Feature\Portal;

use App\Mail\DepositStatusMail;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\User;
use App\States\Deposit\Confirmed;
use App\Support\DepositReceiptPdf;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepositReceiptPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
        Storage::fake('local');
    }

    /**
     * @return array{0: User, 1: Member}
     */
    private function makeMember(): array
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

    public function test_member_can_download_receipt_pdf(): void
    {
        [$user, $member] = $this->makeMember();
        $deposit = Deposit::factory()->underReview()->create(['member_id' => $member->id]);

        $response = $this->actingAs($user)
            ->get("/deposits/{$deposit->id}/receipt");

        $response->assertSuccessful();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            DepositReceiptPdf::filename($deposit),
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_member_cannot_download_another_members_receipt(): void
    {
        [, $owner] = $this->makeMember();
        [$intruder] = $this->makeMember();
        $deposit = Deposit::factory()->underReview()->create(['member_id' => $owner->id]);

        $this->actingAs($intruder)
            ->get("/deposits/{$deposit->id}/receipt")
            ->assertNotFound();
    }

    public function test_confirming_deposit_stores_pdf_and_email_attaches_it(): void
    {
        Mail::fake();

        [, $member] = $this->makeMember();
        $deposit = Deposit::factory()->underReview()->create(['member_id' => $member->id]);

        $deposit->status->transitionTo(Confirmed::class);
        $deposit = $deposit->fresh();

        Storage::disk('local')->assertExists(DepositReceiptPdf::path($deposit));

        Mail::assertQueued(DepositStatusMail::class, function (DepositStatusMail $mail): bool {
            return count($mail->attachments()) === 1;
        });
    }

    public function test_stored_pdf_is_not_regenerated(): void
    {
        [, $member] = $this->makeMember();
        $deposit = Deposit::factory()->underReview()->create(['member_id' => $member->id]);
        $path = DepositReceiptPdf::path($deposit);

        Storage::disk('local')->put($path, 'existing-content');

        DepositReceiptPdf::store($deposit);

        $this->assertSame('existing-content', Storage::disk('local')->get($path));
    }
}
