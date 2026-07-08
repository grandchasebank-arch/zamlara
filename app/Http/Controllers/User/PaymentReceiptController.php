<?php

namespace App\Http\Controllers\User;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StorePaymentReceiptRequest;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Services\FeatureFlagService;
use App\Services\UpgradeRequestService;
use App\Support\ApiResponse;
use App\Support\PaymentReceiptStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentReceiptController extends Controller
{
    public function __construct(
        private PaymentReceiptStorage $storage,
        private FeatureFlagService $featureFlags,
    ) {}

    public function index(Request $request, UpgradeRequest $upgradeRequest): JsonResponse
    {
        $this->authorize('view', $upgradeRequest);

        $receipts = $upgradeRequest->paymentReceipts()
            ->orderByDesc('submitted_at')
            ->get()
            ->map(fn (PaymentReceipt $receipt) => $receipt->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($receipts);
    }

    public function store(
        StorePaymentReceiptRequest $request,
        UpgradeRequest $upgradeRequest,
    ): JsonResponse {
        $this->authorize('view', $upgradeRequest);

        $member = $request->member();

        if (! $this->featureFlags->isEnabled('receipt_upload', $member)) {
            return ApiResponse::error('Receipt upload is not enabled yet.', 'FORBIDDEN', 403);
        }

        if (! in_array($upgradeRequest->status, UpgradeRequestService::uploadableStatuses(), true)) {
            return ApiResponse::error('Cannot upload a receipt for this request status.', 'BAD_REQUEST', 400);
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

            $receipt = PaymentReceipt::query()->create([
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
            return ApiResponse::error($exception->getMessage(), $exception->errorCode, $exception->status);
        }

        return ApiResponse::created($receipt->toApiArray());
    }
}
