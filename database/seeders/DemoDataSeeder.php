<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\EventBooking;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\ProfitDistribution;
use App\Models\Tier;
use App\Models\UpgradeRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Optional demo dataset for local UI review.
     * Requires base tiers — calls TierSeeder if tiers table is empty.
     */
    public function run(): void
    {
        if (Tier::query()->count() === 0) {
            $this->call(TierSeeder::class);
        }

        $upgradeStates = [
            ['state' => 'awaitingPayment', 'receipts' => []],
            ['state' => 'paymentSubmitted', 'receipts' => ['pendingReview']],
            ['state' => 'partiallyPaid', 'receipts' => ['accepted', 'pendingReview']],
            ['state' => 'underReview', 'receipts' => ['accepted']],
            ['state' => 'approved', 'receipts' => ['accepted']],
            ['state' => 'rejected', 'receipts' => ['rejected']],
        ];

        $notificationStates = ['unread', 'read', 'upgrade', 'receipt', null];

        for ($i = 0; $i < 20; $i++) {
            $user = User::factory()->create();

            $memberFactory = Member::factory()->forUser($user);

            if ($i < 3) {
                $memberFactory = $memberFactory->explorer()->inactive();
            } elseif ($i < 10) {
                $memberFactory = $memberFactory->pioneer()->active();
            } elseif ($i < 18) {
                $memberFactory = $memberFactory->vanguard()->active();
            } else {
                $memberFactory = $memberFactory->vanguard()->admin();
            }

            $member = $memberFactory->create();

            $requestCount = fake()->numberBetween(2, 4);

            for ($r = 0; $r < $requestCount; $r++) {
                $mix = fake()->randomElement($upgradeStates);
                /** @var UpgradeRequestFactory $factory */
                $factory = UpgradeRequest::factory()->{$mix['state']}();

                $upgradeRequest = $factory->create([
                    'member_id' => $member->id,
                    'from_tier' => $member->tier === 'Vanguard' ? 'Pioneer' : $member->tier,
                    'to_tier' => $member->tier === 'Explorer' ? 'Pioneer' : 'Vanguard',
                ]);

                foreach ($mix['receipts'] as $receiptState) {
                    PaymentReceipt::factory()
                        ->{$receiptState}()
                        ->create([
                            'upgrade_request_id' => $upgradeRequest->id,
                            'member_id' => $member->id,
                        ]);
                }
            }

            $notificationCount = fake()->numberBetween(3, 6);

            for ($n = 0; $n < $notificationCount; $n++) {
                $state = fake()->randomElement($notificationStates);
                $factory = $state === null
                    ? AppNotification::factory()
                    : AppNotification::factory()->{$state}();

                $factory->create(['member_id' => $member->id]);
            }

            if (fake()->boolean(70)) {
                EventBooking::factory()
                    ->count(fake()->numberBetween(1, 2))
                    ->create(['member_id' => $member->id]);
            }

            if (fake()->boolean(55)) {
                ProfitDistribution::factory()
                    ->count(fake()->numberBetween(1, 2))
                    ->create(['member_id' => $member->id]);
            }
        }
    }
}
