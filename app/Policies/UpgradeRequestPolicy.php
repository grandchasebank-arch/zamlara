<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\UpgradeRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class UpgradeRequestPolicy
{
    public function before(Authenticatable $user, string $ability): ?bool
    {
        if ($user instanceof Admin && $user->isActive()) {
            return true;
        }

        return null;
    }

    public function view(User $user, UpgradeRequest $upgradeRequest): bool    {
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

