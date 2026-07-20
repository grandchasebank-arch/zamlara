<?php

namespace Tests\Feature;

use App\Enums\DepositMethod;
use App\Mail\DepositStatusMail;
use App\Mail\ReceiptReviewMail;
use App\Mail\UpgradeStatusMail;
use App\Mail\WelcomeMail;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\Settings;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\States\Deposit\UnderReview;
use App\Support\DepositReceiptPdf;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberMailContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
        Storage::fake('local');
    }

    private function member(): Member
    {
        $user = User::factory()->create();

        return Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);
    }

    public function test_welcome_mail_links_to_dashboard(): void
    {
        $member = $this->member();
        $html = (new WelcomeMail($member))->render();

        $this->assertStringContainsString('Go to dashboard', $html);
        $this->assertStringContainsString('/dashboard', $html);
        $this->assertStringContainsString($member->name, $html);
        $this->assertStringContainsString('Zamlara Member Portal', $html);
    }

    public function test_member_mail_header_renders_site_logo_when_configured(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('logos/mail-logo.png', 'logo');

        Settings::query()->update(['logo_url' => 'logos/mail-logo.png']);

        $member = $this->member();
        $html = (new WelcomeMail($member))->render();

        $this->assertStringContainsString('mail-logo.png', $html);
        $this->assertStringContainsString('Zamlara Member Portal', $html);
    }

    public function test_deposit_under_review_mail_links_to_deposit_and_shows_method_label(): void
    {
        $member = $this->member();
        $deposit = Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 500,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proofs/a.jpg',
            'reference' => 'ZAML/MAIL-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $html = (new DepositStatusMail($member, $deposit, 'under_review'))->render();

        $this->assertStringContainsString('Deposit Received', $html);
        $this->assertStringContainsString('Bank transfer', $html);
        $this->assertStringContainsString('ZAML/MAIL-JUL26', $html);
        $this->assertStringContainsString('/deposits/'.$deposit->id, $html);
        $this->assertStringContainsString('Track deposit', $html);
        $this->assertStringNotContainsString('bank_transfer', $html);
    }

    public function test_confirmed_deposit_mail_mentions_pdf_when_stored(): void
    {
        $member = $this->member();
        $deposit = Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 500,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => 'proofs/a.jpg',
            'reference' => 'ZAML/CONF-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        DepositReceiptPdf::store($deposit);

        $html = (new DepositStatusMail($member, $deposit, 'confirmed'))->render();

        $this->assertStringContainsString('Deposit Confirmed', $html);
        $this->assertStringContainsString('PDF receipt is attached', $html);
        $this->assertStringContainsString('View receipt', $html);
        $this->assertStringContainsString('/deposits/'.$deposit->id, $html);
        $this->assertCount(1, (new DepositStatusMail($member, $deposit, 'confirmed'))->attachments());
    }

    public function test_upgrade_and_receipt_mails_render_helpful_ctas(): void
    {
        $member = $this->member();
        $upgrade = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => 'Explorer',
            'to_tier' => 'Pioneer',
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => 0,
            'fully_funded' => false,
        ]);
        $receipt = PaymentReceipt::query()->create([
            'upgrade_request_id' => $upgrade->id,
            'member_id' => $member->id,
            'file_url' => 'member/request/receipt.pdf',
            'file_type' => 'pdf',
            'amount_claimed' => 1500,
            'status' => PaymentReceiptStatus::Accepted,
            'submitted_at' => now(),
        ]);

        $upgradeHtml = (new UpgradeStatusMail($member, $upgrade, UpgradeRequestStatus::Approved))->render();
        $this->assertStringContainsString('Upgrade Approved', $upgradeHtml);
        $this->assertStringContainsString('/upgrades', $upgradeHtml);
        $this->assertStringContainsString('View upgrades', $upgradeHtml);

        $receiptHtml = (new ReceiptReviewMail($member, $receipt, PaymentReceiptStatus::Accepted))->render();
        $this->assertStringContainsString('Upgrade Payment Proof Accepted', $receiptHtml);
        $this->assertStringContainsString('/receipts', $receiptHtml);
        $this->assertStringContainsString('View upgrade payment proofs', $receiptHtml);
    }
}
