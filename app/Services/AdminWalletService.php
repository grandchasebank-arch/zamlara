<?php

namespace App\Services;

use App\Exceptions\ApiDomainException;
use App\Models\Admin;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

class AdminWalletService
{
    public function fund(Member $member, float $amount, string $reason, ?Admin $admin = null): Member
    {
        $this->assertPositiveAmount($amount);
        $this->assertReason($reason);

        $member->depositFloat($amount, $this->meta('admin_fund', $reason, $admin));

        return $member->fresh();
    }

    public function debit(Member $member, float $amount, string $reason, ?Admin $admin = null): Member
    {
        $this->assertPositiveAmount($amount);
        $this->assertReason($reason);

        if ($member->balanceFloatNum < $amount) {
            throw new ApiDomainException(
                'INSUFFICIENT_BALANCE',
                'Insufficient wallet balance for this debit.',
                422,
            );
        }

        $member->withdrawFloat($amount, $this->meta('admin_debit', $reason, $admin));

        return $member->fresh();
    }

    public function transfer(Member $from, Member $to, float $amount, string $reason, ?Admin $admin = null): void
    {
        $this->assertPositiveAmount($amount);
        $this->assertReason($reason);

        if ($from->is($to)) {
            throw new ApiDomainException(
                'INVALID_TRANSFER',
                'Cannot transfer to the same member.',
                422,
            );
        }

        if ($from->balanceFloatNum < $amount) {
            throw new ApiDomainException(
                'INSUFFICIENT_BALANCE',
                'Insufficient wallet balance for this transfer.',
                422,
            );
        }

        DB::transaction(function () use ($from, $to, $amount, $reason, $admin): void {
            $meta = $this->meta('admin_transfer', $reason, $admin, [
                'from_member_id' => $from->id,
                'to_member_id' => $to->id,
            ]);

            $from->withdrawFloat($amount, $meta);
            $to->depositFloat($amount, $meta);
        });
    }

    public function clear(Member $member, string $reason, ?Admin $admin = null): Member
    {
        $this->assertReason($reason);

        $balance = $member->balanceFloatNum;

        if ($balance <= 0) {
            return $member;
        }

        $member->withdrawFloat($balance, $this->meta('admin_clear', $reason, $admin));

        return $member->fresh();
    }

    private function assertPositiveAmount(float $amount): void
    {
        if ($amount <= 0) {
            throw new ApiDomainException(
                'INVALID_AMOUNT',
                'Amount must be greater than zero.',
                422,
            );
        }
    }

    private function assertReason(string $reason): void
    {
        if (blank(trim($reason))) {
            throw new ApiDomainException(
                'REASON_REQUIRED',
                'A reason is required for wallet adjustments.',
                422,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function meta(string $type, string $reason, ?Admin $admin, array $extra = []): array
    {
        return [
            'type' => $type,
            'reason' => $reason,
            'admin_id' => $admin?->id,
            'admin_email' => $admin?->email,
            ...$extra,
        ];
    }
}
