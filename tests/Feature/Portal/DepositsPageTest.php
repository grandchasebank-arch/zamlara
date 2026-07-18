<?php

namespace Tests\Feature\Portal;

use App\Enums\DepositMethod;
use App\Http\Controllers\Portal\DepositController;
use App\Models\Deposit;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\User;
use App\States\Deposit\UnderReview;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepositsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, FeatureFlagSeeder::class, SettingsSeeder::class]);
        Storage::fake(config('deposits.disk'));
    }

    public function test_deposits_page_renders_wallet_balance_and_history(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);
        $member->depositFloat(250);

        $this->actingAs($user)
            ->get('/deposits')
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('portal/deposits')
                ->where('walletBalance', 250)
                ->where('hasOpenDeposit', false)
                ->where('allowConcurrentDeposits', true)
                ->has('deposits')
                ->has('totalCount'));
    }

    public function test_new_deposit_page_prefills_amount(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $this->actingAs($user)
            ->get('/deposits/new?amount=1750')
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('portal/deposits-new')
                ->where('prefillAmount', '1750')
                ->has('paymentMethods', 4)
                ->has('quickAmounts'));
    }

    public function test_start_deposit_stores_draft_with_reference_and_redirects_to_payment(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $this->actingAs($user)
            ->post('/deposits/start', [
                'method' => DepositMethod::BankTransfer->value,
                'amount' => 500,
            ])
            ->assertRedirect(route('portal.deposits.payment'));

        $this->actingAs($user)
            ->get('/deposits/payment')
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('portal/deposits-payment')
                ->where('amount', 500)
                ->where('paymentMethod.value', DepositMethod::BankTransfer->value)
                ->has('reference')
                ->has('paymentMethod.pay_to'));
    }

    public function test_payment_page_redirects_without_draft(): void
    {
        $user = User::factory()->create();
        Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $this->actingAs($user)
            ->get('/deposits/payment')
            ->assertRedirect(route('portal.deposits.create'));
    }

    public function test_store_deposit_uses_session_draft_and_opens_receipt(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $response = $this->actingAs($user)
            ->withSession([
                DepositController::DRAFT_SESSION_KEY => [
                    'method' => DepositMethod::BankTransfer->value,
                    'amount' => 750,
                    'reference' => 'ZAML/TESTREF1-JUL26',
                ],
            ])
            ->post('/deposits', [
                'proof' => UploadedFile::fake()->image('proof.jpg'),
            ]);

        $deposit = Deposit::query()->where('member_id', $member->id)->first();

        $this->assertNotNull($deposit);
        $response->assertRedirect(route('portal.deposits.show', $deposit));

        $this->assertDatabaseHas('deposits', [
            'member_id' => $member->id,
            'amount' => 750,
            'method' => DepositMethod::BankTransfer->value,
            'reference' => 'ZAML/TESTREF1-JUL26',
        ]);
    }

    public function test_history_and_receipt_pages_render_for_owner(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $deposit = Deposit::factory()->for($member)->create([
            'method' => DepositMethod::BankTransfer,
            'reference' => 'ZAML/VIEWALL1-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $this->actingAs($user)
            ->get('/deposits/history')
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('portal/deposits-history')
                ->has('deposits', 1));

        $this->actingAs($user)
            ->get("/deposits/{$deposit->id}")
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('portal/deposits-receipt')
                ->where('deposit.reference', 'ZAML/VIEWALL1-JUL26'));
    }

    public function test_new_deposit_redirects_when_open_deposit_exists_and_concurrent_disabled(): void
    {
        FeatureFlag::query()->where('key', 'concurrent_deposits')->update(['enabled' => false]);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Deposit::factory()->for($member)->create([
            'method' => DepositMethod::BankTransfer,
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $this->actingAs($user)
            ->get('/deposits/new')
            ->assertRedirect(route('portal.deposits'));
    }

    public function test_new_deposit_allowed_when_open_deposit_exists_and_concurrent_enabled(): void
    {
        FeatureFlag::query()->where('key', 'concurrent_deposits')->update(['enabled' => true]);

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        Deposit::factory()->for($member)->create([
            'method' => DepositMethod::BankTransfer,
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $this->actingAs($user)
            ->get('/deposits/new')
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('portal/deposits-new'));
    }
}
