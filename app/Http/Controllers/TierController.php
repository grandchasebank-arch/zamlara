<?php

namespace App\Http\Controllers;

use App\Models\Tier;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class TierController extends Controller
{
    public function index(): JsonResponse
    {
        $tiers = Tier::query()
            ->where('is_active', true)
            ->orderBy('rank')
            ->get()
            ->map(fn (Tier $tier) => $tier->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($tiers);
    }
}
