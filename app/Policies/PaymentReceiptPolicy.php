<?php

namespace App\Policies;

use App\Models\PaymentReceipt;
use App\Models\User;

class PaymentReceiptPolicy
{
    public function view(User $user, PaymentReceipt $paymentReceipt): bool
    {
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
