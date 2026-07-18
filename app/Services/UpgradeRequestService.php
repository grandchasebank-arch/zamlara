<?php

namespace App\Services;

use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Models\Member;
use App\Models\Settings;
use App\Models\Tier;
use App\Models\TierChangeHistory;
use App\Models\UpgradeRequest;
use Illuminate\Support\Collection;

class UpgradeRequestService
{
    public function __construct(private UpgradeFundingService $funding) {}

    /**
     * Statuses where a request is still in progress (blocks duplicate to_tier).
     *
     * @return list<UpgradeRequestStatus>
     */
    public static function inFlightStatuses(): array
    {
        return [
            UpgradeRequestStatus::Requested,
            UpgradeRequestStatus::UnderReview,
        ];
    }

    /**
     * @return list<UpgradeRequestStatus>
     */
    public static function cancellableStatuses(): array
    {
        return [
            UpgradeRequestStatus::Requested,
            UpgradeRequestStatus::UnderReview,
        ];
    }

    /**
     * Legacy payment receipt uploads (deprecated — use deposits).
     *
     * @return list<UpgradeRequestStatus>
     */
    public static function uploadableStatuses(): array
    {
        return [
            UpgradeRequestStatus::UnderReview,
        ];
    }

    public function assertUpgradeEnabled(): void
    {
        if (! Settings::current()->upgrade_enabled) {
            throw new ApiDomainException(
                errorCode: 'UPGRADE_DISABLED',
                message: 'Upgrades are temporarily disabled.',
                status: 403,
            );
        }
    }

    public function validateTierRank(string $fromTierName, string $toTierName): void
    {
        $fromTier = Tier::query()->where('name', $fromTierName)->where('is_active', true)->first();
        $toTier = Tier::query()->where('name', $toTierName)->where('is_active', true)->first();

        if ($fromTier === null || $toTier === null) {
            throw new ApiDomainException(
                errorCode: 'BAD_REQUEST',
                message: 'Invalid tier.',
                status: 400,
            );
        }

        if ($toTier->rank <= $fromTier->rank) {
            throw new ApiDomainException(
                errorCode: 'TIER_RANK_TOO_LOW',
                message: 'Requested tier must be higher than current tier.',
                status: 400,
            );
        }
    }

    public function hasInFlightRequest(Member $member, string $toTierName): bool
    {
        return UpgradeRequest::query()
            ->where('member_id', $member->id)
            ->where('to_tier', $toTierName)
            ->whereIn('status', self::inFlightStatusValues())
            ->exists();
    }

    public function submit(Member $member, string $fromTierName, string $toTierName): UpgradeRequest
    {
        $this->assertUpgradeEnabled();
        $this->validateTierRank($fromTierName, $toTierName);

        if ($this->hasInFlightRequest($member, $toTierName)) {
            throw new ApiDomainException(
                errorCode: 'CONFLICT',
                message: 'You already have an active request for this tier. Cancel it first or choose a different tier.',
                status: 409,
            );
        }

        $member->refresh();
        $toTier = Tier::query()->where('name', $toTierName)->firstOrFail();
        $walletBalance = $member->balanceFloatNum;
        $tierPrice = (float) $toTier->price;

        $upgradeRequest = UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => $fromTierName,
            'to_tier' => $toTierName,
            'status' => UpgradeRequestStatus::UnderReview,
            'funded_amount' => $walletBalance,
            'fully_funded' => $walletBalance >= $tierPrice,
        ]);

        return $upgradeRequest->fresh(['member', 'toTier']);
    }

    /**
     * @return Collection<int, UpgradeRequest>
     */
    public function listForMember(Member $member): Collection
    {
        return UpgradeRequest::query()
            ->where('member_id', $member->id)
            ->with(['toTier', 'member'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function cancel(Member $member, UpgradeRequest $upgradeRequest): void
    {
        if ($upgradeRequest->member_id !== $member->id) {
            throw new ApiDomainException(
                errorCode: 'FORBIDDEN',
                message: 'You do not have permission to perform this action.',
                status: 403,
            );
        }

        if (! in_array($upgradeRequest->status, self::cancellableStatuses(), true)) {
            throw new ApiDomainException(
                errorCode: 'BAD_REQUEST',
                message: 'Only in-flight requests can be cancelled.',
                status: 400,
            );
        }

        $upgradeRequest->delete();
    }

    public function applyApprovedUpgrade(UpgradeRequest $upgradeRequest, Member $reviewer): void
    {
        $upgradeRequest->loadMissing(['member', 'toTier']);

        $tierPrice = (float) $upgradeRequest->toTier->price;
        $member = $upgradeRequest->member;

        $member->withdrawFloat($tierPrice, [
            'upgrade_request_id' => $upgradeRequest->id,
        ]);

        TierChangeHistory::query()->create([
            'member_id' => $upgradeRequest->member_id,
            'changed_by' => $reviewer->id,
            'previous_tier' => $upgradeRequest->from_tier,
            'new_tier' => $upgradeRequest->to_tier,
            'changed_at' => now(),
        ]);

        $upgradeRequest->member->update([
            'tier' => $upgradeRequest->to_tier,
        ]);
    }

    public function canApprove(UpgradeRequest $upgradeRequest): bool
    {
        $upgradeRequest->loadMissing('toTier');
        $member = $upgradeRequest->member;
        $member?->refresh();

        return $member !== null
            && $member->balanceFloatNum >= (float) $upgradeRequest->toTier->price;
    }

    /**
     * @return list<string>
     */
    private static function inFlightStatusValues(): array
    {
        return array_map(
            fn (UpgradeRequestStatus $status) => $status->value,
            self::inFlightStatuses(),
        );
    }
}
