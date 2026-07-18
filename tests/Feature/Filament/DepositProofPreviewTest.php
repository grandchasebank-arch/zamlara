<?php

namespace Tests\Feature\Filament;

use App\Enums\DepositMethod;
use App\Models\Admin;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\User;
use App\States\Deposit\UnderReview;
use App\Support\DepositProofStorage;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepositProofPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([TierSeeder::class, SettingsSeeder::class]);
        Storage::fake(DepositProofStorage::disk());
    }

    public function test_admin_can_view_deposit_proof_file(): void
    {
        $admin = Admin::factory()->create([
            'email' => 'proof-admin@example.com',
        ]);

        $member = Member::query()->create([
            'user_id' => User::factory()->create()->id,
            'email' => 'member-proof@example.com',
            'name' => 'Member',
            'tier' => 'Explorer',
        ]);

        $file = UploadedFile::fake()->image('proof.jpg');
        $path = app(DepositProofStorage::class)->store($member->id, $file);

        $deposit = Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 100,
            'method' => DepositMethod::BankTransfer,
            'proof_path' => $path,
            'reference' => 'ZAML/PROOFCHK-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $this->assertNotNull($deposit->proofUrl());
        $this->assertStringContainsString('/admin/deposits/'.$deposit->id.'/proof', $deposit->proofUrl());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.deposits.proof', $deposit))
            ->assertOk();
    }

    public function test_guest_cannot_view_deposit_proof_file(): void
    {
        $member = Member::query()->create([
            'user_id' => User::factory()->create()->id,
            'email' => 'member-proof2@example.com',
            'name' => 'Member',
            'tier' => 'Explorer',
        ]);

        $file = UploadedFile::fake()->image('proof.jpg');
        $path = app(DepositProofStorage::class)->store($member->id, $file);

        $deposit = Deposit::query()->create([
            'member_id' => $member->id,
            'amount' => 50,
            'method' => DepositMethod::Paypal,
            'proof_path' => $path,
            'reference' => 'ZAML/PROOFCHK2-JUL26',
            'status' => UnderReview::class,
            'open_slot' => $member->id,
        ]);

        $this->get(route('admin.deposits.proof', $deposit))
            ->assertRedirect();
    }
}
