<?php

namespace App\Observers;

use App\Models\UpgradeRequest;
use App\Services\NotificationService;

class UpgradeRequestObserver
{
    public function __construct(private NotificationService $notifications) {}

    public function created(UpgradeRequest $upgradeRequest): void
    {
        $this->notifyIfPossible($upgradeRequest);
    }

    public function updated(UpgradeRequest $upgradeRequest): void
    {
        if (! $upgradeRequest->wasChanged('status')) {
            return;
        }

        $this->notifyIfPossible($upgradeRequest);
    }

    private function notifyIfPossible(UpgradeRequest $upgradeRequest): void
    {
        $upgradeRequest->loadMissing('member');

        if ($upgradeRequest->member === null) {
            return;
        }

        $this->notifications->notifyUpgradeStatus(
            $upgradeRequest->member,
            $upgradeRequest->status,
            $upgradeRequest->admin_notes,
            $upgradeRequest,
        );
    }
}
