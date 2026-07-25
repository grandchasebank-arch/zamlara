<?php

namespace Database\Seeders;

use App\Enums\FeatureFlagCategory;
use App\Models\FeatureFlag;
use Illuminate\Database\Seeder;

class FeatureFlagSeeder extends Seeder
{
    public function run(): void
    {
        $flags = [
            [
                'key' => 'concurrent_deposits',
                'label' => 'Concurrent deposits',
                'description' => 'Allow members to submit another deposit while one is still pending review',
                'category' => FeatureFlagCategory::Payment,
                'enabled' => true,
            ],
            [
                'key' => 'receipt_upload',
                'label' => 'Receipt upload',
                'description' => 'Member can upload payment receipts',
                'category' => FeatureFlagCategory::Payment,
                'enabled' => true,
            ],
            [
                'key' => 'split_payment',
                'label' => 'Split payment',
                'description' => 'Allow partial payments across multiple receipts',
                'category' => FeatureFlagCategory::Payment,
                'enabled' => true,
            ],
            [
                'key' => 'payment_instructions',
                'label' => 'Payment instructions',
                'description' => 'Show payment instructions page instead of legacy submit',
                'category' => FeatureFlagCategory::Payment,
                'enabled' => true,
            ],
            [
                'key' => 'achievements_tab',
                'label' => 'Achievements tab',
                'description' => 'Show achievements sub-tab on Badges',
                'category' => FeatureFlagCategory::Dashboard,
                'enabled' => true,
            ],
            [
                'key' => 'network_teaser',
                'label' => 'Network teaser',
                'description' => 'Home community teaser card',
                'category' => FeatureFlagCategory::Dashboard,
                'enabled' => false,
            ],
            [
                'key' => 'rewards_teaser',
                'label' => 'Rewards teaser',
                'description' => 'Home rewards progress teaser',
                'category' => FeatureFlagCategory::Dashboard,
                'enabled' => false,
            ],
            [
                'key' => 'floating_upgrade_cta',
                'label' => 'Floating upgrade CTA',
                'description' => 'Persistent floating upgrade button',
                'category' => FeatureFlagCategory::Dashboard,
                'enabled' => true,
            ],
            [
                'key' => 'account_close_request',
                'label' => 'Account close request',
                'description' => 'Let members send a close-account request with a note to administrators (does not delete the account)',
                'category' => FeatureFlagCategory::Dashboard,
                'enabled' => true,
            ],
            [
                'key' => 'receipt_review_inbox',
                'label' => 'Receipt review inbox',
                'description' => 'Admin flat receipt review queue',
                'category' => FeatureFlagCategory::Admin,
                'enabled' => true,
            ],
            [
                'key' => 'email_notifications',
                'label' => 'Email notifications',
                'description' => 'Send member and admin emails for domain events and bulk messages',
                'category' => FeatureFlagCategory::Admin,
                'enabled' => true,
            ],
        ];

        foreach ($flags as $flag) {
            FeatureFlag::query()->updateOrCreate(
                ['key' => $flag['key']],
                $flag,
            );
        }
    }
}
