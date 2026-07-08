<?php

namespace App\Services;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\Settings;
use App\Models\Tier;
use App\Models\TierChangeHistory;
use App\Models\UpgradeRequest;
use Illuminate\Support\Collection;

class UpgradeRequestService
{
    /**
     * Statuses where a request is still in progress (blocks duplicate to_tier).
     *
     * @return list<UpgradeRequestStatus>
     */
    public static function inFlightStatuses(): array
    {
        return [
            UpgradeRequestStatus::Requested,
            UpgradeRequestStatus::AwaitingPayment,
            UpgradeRequestStatus::PaymentSubmitted,
            UpgradeRequestStatus::UnderReview,
            UpgradeRequestStatus::PartiallyPaid,
            UpgradeRequestStatus::Pending,
        ];
    }

    /**
     * @return list<UpgradeRequestStatus>
     */
    public static function cancellableStatuses(): array
    {
        return [
            UpgradeRequestStatus::Requested,
            UpgradeRequestStatus::AwaitingPayment,
            UpgradeRequestStatus::Pending,
        ];
    }

    /**
     * @return list<UpgradeRequestStatus>
     */
    public static function uploadableStatuses(): array
    {
        return [
            UpgradeRequestStatus::AwaitingPayment,
            UpgradeRequestStatus::PaymentSubmitted,
            UpgradeRequestStatus::UnderReview,
            UpgradeRequestStatus::PartiallyPaid,
            UpgradeRequestStatus::Rejected,
            UpgradeRequestStatus::Requested,
            UpgradeRequestStatus::Pending,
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

        $toTier = Tier::query()->where('name', $toTierName)->firstOrFail();

        return UpgradeRequest::query()->create([
            'member_id' => $member->id,
            'from_tier' => $fromTierName,
            'to_tier' => $toTierName,
            'status' => UpgradeRequestStatus::AwaitingPayment,
            'total_amount' => $toTier->price,
            'amount_paid' => 0,
        ]);
    }

    /**
     * @return Collection<int, UpgradeRequest>
     */
    public function listForMember(Member $member): Collection
    {
        return UpgradeRequest::query()
            ->where('member_id', $member->id)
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
                message: 'Only requests awaiting payment can be cancelled.',
                status: 400,
            );
        }

        $hasAcceptedReceipt = PaymentReceipt::query()
            ->where('upgrade_request_id', $upgradeRequest->id)
            ->where('status', PaymentReceiptStatus::Accepted)
            ->exists();

        if ($hasAcceptedReceipt) {
            throw new ApiDomainException(
                errorCode: 'BAD_REQUEST',
                message: 'Cannot cancel after a receipt has been accepted.',
                status: 400,
            );
        }

        $upgradeRequest->delete();
    }

    public function applyApprovedUpgrade(UpgradeRequest $upgradeRequest, Member $reviewer): void
    {
        $upgradeRequest->loadMissing('member');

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
