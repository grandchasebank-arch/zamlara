<?php

namespace App\Services;

use App\Enums\UpgradeRequestStatus;
use App\Models\Member;
use App\Models\Tier;
use App\Models\UpgradeRequest;
use Illuminate\Support\Collection;

class UpgradeFundingService
{
    /**
     * @return Collection<int, UpgradeRequest>
     */
    public function recheckForMember(Member $member): Collection
    {
        $member->refresh();

        $requests = UpgradeRequest::query()
            ->where('member_id', $member->id)
            ->where('status', UpgradeRequestStatus::UnderReview)
            ->get();

        foreach ($requests as $request) {
            $this->recheckRequest($request, $member);
        }

        return $requests;
    }

    public function recheckRequest(UpgradeRequest $upgradeRequest, ?Member $member = null): UpgradeRequest
    {
        $member ??= $upgradeRequest->member;
        $member?->refresh();

        $tierPrice = (float) Tier::query()
            ->where('name', $upgradeRequest->to_tier)
            ->value('price');

        $fullyFunded = $member !== null && $member->balanceFloatNum >= $tierPrice;

        if ($upgradeRequest->fully_funded !== $fullyFunded) {
            $upgradeRequest->update(['fully_funded' => $fullyFunded]);
        }

        return $upgradeRequest->fresh();
    }

    public function tierPrice(UpgradeRequest $upgradeRequest): float
    {
        return (float) Tier::query()
            ->where('name', $upgradeRequest->to_tier)
            ->value('price');
    }

    public function shortfall(UpgradeRequest $upgradeRequest, ?Member $member = null): float
    {
        $member ??= $upgradeRequest->member;
        $tierPrice = $this->tierPrice($upgradeRequest);
        $balance = $member !== null ? $member->balanceFloatNum : 0.0;

        return max(0, $tierPrice - $balance);
    }
}
