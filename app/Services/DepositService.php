<?php

namespace App\Services;

use App\Enums\DepositMethod;
use App\Exceptions\ApiDomainException;
use App\Models\Deposit;
use App\Models\Member;
use App\States\Deposit\Confirmed;
use App\States\Deposit\Rejected;
use App\States\Deposit\UnderReview;
use App\Support\DepositProofStorage;
use App\Support\DepositReference;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DepositService
{
    public function __construct(
        private DepositProofStorage $storage,
        private UpgradeFundingService $upgradeFunding,
        private FeatureFlagService $featureFlags,
    ) {}

    public function allowsConcurrentDeposits(?Member $member = null): bool
    {
        return $this->featureFlags->isEnabled('concurrent_deposits', $member);
    }

    public function hasOpenDeposit(Member $member): bool
    {
        return Deposit::query()
            ->where('member_id', $member->id)
            ->whereNotNull('open_slot')
            ->exists();
    }

    public function assertNoOpenDeposit(Member $member): void
    {
        if ($this->allowsConcurrentDeposits($member)) {
            return;
        }

        if ($this->hasOpenDeposit($member)) {
            throw new ApiDomainException(
                errorCode: 'CONFLICT',
                message: 'You already have a deposit awaiting review. Please wait for it to be processed.',
                status: 409,
            );
        }
    }

    public function submit(
        Member $member,
        DepositMethod $method,
        float $amount,
        UploadedFile $proof,
        ?string $reference = null,
    ): Deposit {
        if ($amount <= 0) {
            throw new ApiDomainException(
                errorCode: 'BAD_REQUEST',
                message: 'Amount must be greater than zero.',
                status: 400,
            );
        }

        $this->assertNoOpenDeposit($member);

        $reference = filled($reference) ? trim((string) $reference) : DepositReference::generate();
        $concurrent = $this->allowsConcurrentDeposits($member);

        return DB::transaction(function () use ($member, $method, $amount, $proof, $reference, $concurrent): Deposit {
            $proofPath = $this->storage->store($member->id, $proof);

            $deposit = Deposit::query()->create([
                'member_id' => $member->id,
                'amount' => $amount,
                'method' => $method,
                'proof_path' => $proofPath,
                'reference' => $reference,
                // Unique open_slot: member id locks to one open deposit; deposit id allows many.
                'open_slot' => $concurrent ? null : $member->id,
            ]);

            if ($concurrent) {
                $deposit->forceFill(['open_slot' => $deposit->id])->save();
            }

            $deposit->status->transitionTo(UnderReview::class);
            $deposit->save();

            return $deposit->fresh();
        });
    }

    public function approve(Deposit $deposit, Member $reviewer, ?string $adminNote = null): Deposit
    {
        if (! $deposit->status->equals(UnderReview::class)) {
            throw new ApiDomainException(
                errorCode: 'BAD_REQUEST',
                message: 'Only deposits under review can be approved.',
                status: 400,
            );
        }

        return DB::transaction(function () use ($deposit, $reviewer, $adminNote): Deposit {
            $deposit->refresh();

            $deposit->status->transitionTo(Confirmed::class);
            $deposit->fill([
                'admin_note' => $adminNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'open_slot' => null,
            ]);
            $deposit->save();

            $member = $deposit->member;
            $member->depositFloat((float) $deposit->amount, [
                'deposit_id' => $deposit->id,
            ]);
            $member->refresh();

            $this->upgradeFunding->recheckForMember($member);

            return $deposit->fresh();
        });
    }

    public function reject(Deposit $deposit, Member $reviewer, ?string $adminNote = null): Deposit
    {
        if (! $deposit->status->equals(UnderReview::class)) {
            throw new ApiDomainException(
                errorCode: 'BAD_REQUEST',
                message: 'Only deposits under review can be rejected.',
                status: 400,
            );
        }

        return DB::transaction(function () use ($deposit, $reviewer, $adminNote): Deposit {
            $deposit->refresh();

            $deposit->status->transitionTo(Rejected::class);
            $deposit->fill([
                'admin_note' => $adminNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'open_slot' => null,
            ]);
            $deposit->save();

            return $deposit->fresh();
        });
    }

    public function findForMember(Member $member, string $depositId): Deposit
    {
        $deposit = Deposit::query()
            ->where('member_id', $member->id)
            ->whereKey($depositId)
            ->first();

        if ($deposit === null) {
            throw new ApiDomainException(
                errorCode: 'NOT_FOUND',
                message: 'Deposit not found.',
                status: 404,
            );
        }

        return $deposit;
    }

    /**
     * @return Collection<int, Deposit>
     */
    public function listForMember(Member $member, ?int $limit = null): Collection
    {
        $query = Deposit::query()
            ->where('member_id', $member->id)
            ->orderByDesc('created_at');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $deposits = $query->get();

        foreach ($deposits as $deposit) {
            if (blank($deposit->reference)) {
                $deposit->forceFill([
                    'reference' => DepositReference::generate(),
                ])->save();
            }
        }

        return $deposits->fresh() ?? $deposits;
    }
}
