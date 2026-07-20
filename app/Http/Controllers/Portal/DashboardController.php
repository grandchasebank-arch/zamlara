<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\UpgradeRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $member = $request->user()?->member;

        $upgradeRequests = $member === null
            ? []
            : UpgradeRequest::query()
                ->where('member_id', $member->id)
                ->with(['toTier', 'member'])
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (UpgradeRequest $upgradeRequest) => $upgradeRequest->toApiArray())
                ->values()
                ->all();

        $recentDeposits = $member === null
            ? []
            : Deposit::query()
                ->where('member_id', $member->id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (Deposit $deposit) => $deposit->toApiArray())
                ->values()
                ->all();

        return Inertia::render('portal/dashboard', [
            'upgradeRequests' => $upgradeRequests,
            'recentDeposits' => $recentDeposits,
        ]);
    }
}
