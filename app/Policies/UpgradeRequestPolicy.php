<?php

namespace App\Policies;

use App\Models\UpgradeRequest;
use App\Models\User;

class UpgradeRequestPolicy
{
    public function view(User $user, UpgradeRequest $upgradeRequest): bool
    {
        return $this->owns($user, $upgradeRequest->member_id);
    }

    public function update(User $user, UpgradeRequest $upgradeRequest): bool
    {
        return $this->owns($user, $upgradeRequest->member_id);
    }

    public function delete(User $user, UpgradeRequest $upgradeRequest): bool
    {
        return $this->owns($user, $upgradeRequest->member_id);
    }

    private function owns(User $user, string $memberId): bool
    {
        $member = $user->member;

        return $member !== null && $member->id === $memberId;
    }
}
