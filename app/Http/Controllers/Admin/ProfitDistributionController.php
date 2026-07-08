<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfitDistribution;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProfitDistributionController extends Controller
{
    public function index(): JsonResponse
    {
        $items = ProfitDistribution::query()
            ->orderByDesc('period_month')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (ProfitDistribution $distribution) => $distribution->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($items);
    }
}
