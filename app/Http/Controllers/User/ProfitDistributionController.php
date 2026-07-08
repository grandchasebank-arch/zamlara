<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ProfitDistribution;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfitDistributionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = ProfitDistribution::query()
            ->where('member_id', $request->member()->id)
            ->orderByDesc('period_month')
            ->get()
            ->map(fn (ProfitDistribution $distribution) => $distribution->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($items);
    }

    public function show(Request $request, ProfitDistribution $profitDistribution): JsonResponse
    {
        if ($profitDistribution->member_id !== $request->member()->id) {
            return ApiResponse::error('Profit distribution not found.', 'NOT_FOUND', 404);
        }

        return ApiResponse::success($profitDistribution->toApiArray());
    }
}
