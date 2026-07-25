<?php

namespace App\Services;

use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\MemberFeatureOverride;

class FeatureFlagService
{
    /**
     * Member-facing flags (excludes admin-only keys such as receipt_review_inbox).
     *
     * @var list<string>
     */
    private const MEMBER_PUBLIC_FLAGS = [
        'receipt_upload',
        'split_payment',
        'payment_instructions',
        'concurrent_deposits',
        'achievements_tab',
        'network_teaser',
        'rewards_teaser',
        'floating_upgrade_cta',
        'account_close_request',
    ];

    public function isEnabled(string $key, ?Member $member = null): bool
    {
        if ($member !== null) {
            $override = MemberFeatureOverride::query()
                ->where('member_id', $member->id)
                ->where('flag_key', $key)
                ->first();

            if ($override !== null) {
                return $override->enabled;
            }
        }

        $flag = FeatureFlag::query()->find($key);

        return $flag?->enabled ?? false;
    }

    /**
     * @return array<string, bool>
     */
    public function resolvedForMember(?Member $member = null): array
    {
        $resolved = [];

        foreach (self::MEMBER_PUBLIC_FLAGS as $key) {
            $resolved[$key] = $this->isEnabled($key, $member);
        }

        return $resolved;
    }
}
