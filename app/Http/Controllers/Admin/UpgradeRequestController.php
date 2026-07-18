<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewPaymentReceiptRequest;
use App\Http\Requests\Admin\UpdateUpgradeRequestRequest;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Services\ReceiptReviewService;
use App\Services\UpgradeRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UpgradeRequestController extends Controller
{
    public function __construct(
        private UpgradeRequestService $upgradeRequests,
        private ReceiptReviewService $receiptReviews,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim();

        $items = UpgradeRequest::query()
            ->with('member')
            ->when($search->isNotEmpty(), function ($query) use ($search): void {
                $term = '%'.$search->toString().'%';
                $query->whereHas('member', function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (UpgradeRequest $upgradeRequest) => $upgradeRequest->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($items);
    }

    public function update(
        UpdateUpgradeRequestRequest $request,
        UpgradeRequest $upgradeRequest,
    ): JsonResponse {
        $reviewer = $request->member();
        $oldStatus = $upgradeRequest->status;

        $upgradeRequest->fill($request->validated());
        $upgradeRequest->reviewed_by = $reviewer->id;
        $upgradeRequest->reviewed_at = now();
        $upgradeRequest->save();

        if (
            $upgradeRequest->status === UpgradeRequestStatus::Approved
            && $oldStatus !== UpgradeRequestStatus::Approved
        ) {
            if (! $this->upgradeRequests->canApprove($upgradeRequest)) {
                return ApiResponse::error('Insufficient wallet balance to approve.', 'BAD_REQUEST', 400);
            }

            $this->upgradeRequests->applyApprovedUpgrade($upgradeRequest, $reviewer);
        }

        return ApiResponse::success($upgradeRequest->fresh()->toApiArray());
    }

    public function reviewReceipt(
        ReviewPaymentReceiptRequest $request,
        PaymentReceipt $paymentReceipt,
    ): JsonResponse {
        try {
            $status = PaymentReceiptStatus::from($request->string('status')->toString());
            $adminNote = $request->validated('admin_note');

            $receipt = $status === PaymentReceiptStatus::Accepted
                ? $this->receiptReviews->accept($paymentReceipt, $request->member(), $adminNote)
                : $this->receiptReviews->reject($paymentReceipt, $request->member(), $adminNote);

            $upgradeRequest = $receipt->upgradeRequest()->first();
        } catch (ApiDomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->errorCode, $exception->status);
        }

        return ApiResponse::success([
            'receipt' => $receipt->toApiArray(),
            'request' => $upgradeRequest?->toApiArray(),
        ]);
    }
}
