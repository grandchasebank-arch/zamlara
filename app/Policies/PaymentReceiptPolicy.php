<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PaymentReceipt;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class PaymentReceiptPolicy
{
    public function before(Authenticatable $user, string $ability): ?bool
    {
        if ($user instanceof Admin && $user->isActive()) {
            return true;
        }

        return null;
    }

    public function view(User $user, PaymentReceipt $paymentReceipt): bool    {
        return $this->owns($user, $paymentReceipt->member_id);
    }

    public function update(User $user, PaymentReceipt $paymentReceipt): bool
    {
        return $this->owns($user, $paymentReceipt->member_id);
    }

    private function owns(User $user, string $memberId): bool
    {
        $member = $user->member;

        return $member !== null && $member->id === $memberId;
    }
}

