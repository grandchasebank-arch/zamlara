<?php

namespace App\Http\Controllers\User;

use App\Exceptions\ApiDomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUpgradeRequestRequest;
use App\Models\UpgradeRequest;
use App\Services\UpgradeRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UpgradeRequestController extends Controller
{
    public function __construct(private UpgradeRequestService $upgradeRequests) {}

    public function index(Request $request): JsonResponse
    {
        $items = $this->upgradeRequests
            ->listForMember($request->member())
            ->map(fn (UpgradeRequest $upgradeRequest) => $upgradeRequest->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($items);
    }

    public function store(StoreUpgradeRequestRequest $request): JsonResponse
    {
        try {
            $member = $request->member();
            $fromTier = $request->string('from_tier')->toString() ?: $member->tier;

            $upgradeRequest = $this->upgradeRequests->submit(
                $member,
                $fromTier,
                $request->string('to_tier')->toString(),
            );
        } catch (ApiDomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->errorCode, $exception->status);
        }

        return ApiResponse::created($upgradeRequest->toApiArray());
    }

    public function show(Request $request, UpgradeRequest $upgradeRequest): JsonResponse
    {
        $this->authorize('view', $upgradeRequest);

        return ApiResponse::success($upgradeRequest->toApiArray());
    }

    public function destroy(Request $request, UpgradeRequest $upgradeRequest): JsonResponse
    {
        $this->authorize('delete', $upgradeRequest);

        try {
            $this->upgradeRequests->cancel($request->member(), $upgradeRequest);
        } catch (ApiDomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->errorCode, $exception->status);
        }

        return ApiResponse::success(['message' => 'Request cancelled.']);
    }
}
