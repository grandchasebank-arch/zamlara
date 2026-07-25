<?php

namespace App\Services;

use App\Enums\AccountCloseRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Models\AccountCloseRequest;
use App\Models\Member;

class AccountCloseRequestService
{
    public function __construct(
        private FeatureFlagService $featureFlags,
        private NotificationService $notifications,
    ) {}

    public function submit(Member $member, string $note): AccountCloseRequest
    {
        if (! $this->featureFlags->isEnabled('account_close_request', $member)) {
            throw new ApiDomainException('FEATURE_DISABLED', 'Account close requests are currently disabled.', 403);
        }

        $pending = AccountCloseRequest::query()
            ->where('member_id', $member->id)
            ->where('status', AccountCloseRequestStatus::Pending)
            ->exists();

        if ($pending) {
            throw new ApiDomainException(
                'ALREADY_PENDING',
                'You already have a close-account request awaiting review.',
                422,
            );
        }

        $request = AccountCloseRequest::query()->create([
            'member_id' => $member->id,
            'note' => $note,
            'status' => AccountCloseRequestStatus::Pending,
        ]);

        $this->notifications->notifyAccountCloseRequest($member, $request);

        return $request;
    }
}
