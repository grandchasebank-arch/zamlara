<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\FeatureFlagService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeatureFlagController extends Controller
{
    public function __construct(private FeatureFlagService $featureFlags) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->featureFlags->resolvedForMember($request->member()),
        );
    }
}
