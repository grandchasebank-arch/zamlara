<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\RedirectsWithPortalErrors;
use App\Http\Requests\Portal\StoreReceiptRequest;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Services\FeatureFlagService;
use App\Services\UpgradeRequestService;
use App\Support\PaymentReceiptStorage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReceiptController extends Controller
{
    use RedirectsWithPortalErrors;

    public function __construct(
        private PaymentReceiptStorage $storage,
        private FeatureFlagService $featureFlags,
    ) {}

    public function index(Request $request): Response
    {
        $member = $request->member();

        $receipts = PaymentReceipt::query()
            ->where('member_id', $member->id)
            ->with('upgradeRequest')
            ->orderByDesc('submitted_at')
            ->get()
            ->map(function (PaymentReceipt $receipt) {
                $data = $receipt->toApiArray();
                $data['upgrade_to_tier'] = $receipt->upgradeRequest?->to_tier;

                return $data;
            })
            ->values()
            ->all();

        $uploadableRequests = UpgradeRequest::query()
            ->where('member_id', $member->id)
            ->whereIn('status', array_map(
                fn (UpgradeRequestStatus $status) => $status->value,
                UpgradeRequestService::uploadableStatuses(),
            ))
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (UpgradeRequest $upgradeRequest) => [
                'id' => $upgradeRequest->id,
                'label' => "{$upgradeRequest->from_tier} → {$upgradeRequest->to_tier} ({$upgradeRequest->status->value})",
            ])
            ->values()
            ->all();

        return Inertia::render('portal/receipts', [
            'receipts' => $receipts,
            'uploadableRequests' => $uploadableRequests,
            'receiptUploadEnabled' => $this->featureFlags->isEnabled('receipt_upload', $member),
            'paymentInstructionsEnabled' => $this->featureFlags->isEnabled('payment_instructions', $member),
            'splitPaymentEnabled' => $this->featureFlags->isEnabled('split_payment', $member),
        ]);
    }

    public function store(StoreReceiptRequest $request)
    {
        $member = $request->member();
        $upgradeRequest = UpgradeRequest::query()->findOrFail($request->string('upgrade_request_id')->toString());

        $this->authorize('view', $upgradeRequest);

        if (! $this->featureFlags->isEnabled('receipt_upload', $member)) {
            return back()->withErrors(['portal' => 'Receipt upload is not enabled yet.']);
        }

        if (! in_array($upgradeRequest->status, UpgradeRequestService::uploadableStatuses(), true)) {
            return back()->withErrors(['portal' => 'Cannot upload a receipt for this request status.']);
        }

        try {
            $uploadedFile = $request->file('file');
            $fileType = PaymentReceiptStorage::mimeToFileType($uploadedFile->getMimeType());

            if ($fileType === null) {
                throw new ApiDomainException(
                    errorCode: 'VALIDATION_ERROR',
                    message: 'File must be PDF or image (JPEG, PNG, WebP).',
                    status: 422,
                );
            }

            $path = $this->storage->store(
                $member->id,
                $upgradeRequest->id,
                $uploadedFile,
            );

            PaymentReceipt::query()->create([
                'upgrade_request_id' => $upgradeRequest->id,
                'member_id' => $member->id,
                'file_url' => $path,
                'file_type' => $fileType,
                'amount_claimed' => $request->validated('amount_claimed'),
                'member_note' => $request->validated('member_note'),
                'status' => PaymentReceiptStatus::PendingReview,
                'submitted_at' => now(),
            ]);

            $upgradeRequest->update([
                'status' => UpgradeRequestStatus::PaymentSubmitted,
            ]);
        } catch (ApiDomainException $exception) {
            return $this->backWithDomainError($exception);
        }

        return redirect()
            ->route('portal.receipts')
            ->with('success', 'Receipt uploaded.');
    }
}
