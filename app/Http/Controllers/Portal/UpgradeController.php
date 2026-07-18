<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\ApiDomainException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\RedirectsWithPortalErrors;
use App\Http\Requests\Portal\StoreUpgradeRequest;
use App\Models\Settings;
use App\Models\Tier;
use App\Models\UpgradeRequest;
use App\Services\UpgradeRequestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UpgradeController extends Controller
{
    use RedirectsWithPortalErrors;

    public function __construct(private UpgradeRequestService $upgradeRequests) {}

    public function index(Request $request): Response
    {
        $member = $request->member();
        $member->refresh();
        $currentRank = Tier::query()->where('name', $member->tier)->value('rank') ?? 0;

        $availableTiers = Tier::query()
            ->where('is_active', true)
            ->where('rank', '>', $currentRank)
            ->orderBy('rank')
            ->get()
            ->map(fn (Tier $tier) => $tier->toApiArray())
            ->values()
            ->all();

        $upgradeRequests = $this->upgradeRequests
            ->listForMember($member)
            ->map(fn (UpgradeRequest $upgradeRequest) => array_merge(
                $upgradeRequest->toApiArray(),
                ['can_cancel' => in_array($upgradeRequest->status, UpgradeRequestService::cancellableStatuses(), true)],
            ))
            ->values()
            ->all();

        return Inertia::render('portal/upgrades', [
            'upgradeRequests' => $upgradeRequests,
            'availableTiers' => $availableTiers,
            'upgradeEnabled' => Settings::current()->upgrade_enabled,
            'walletBalance' => $member->balanceFloatNum,
        ]);
    }

    public function store(StoreUpgradeRequest $request)
    {
        try {
            $member = $request->member();
            $this->upgradeRequests->submit(
                $member,
                $member->tier,
                $request->string('to_tier')->toString(),
            );
        } catch (ApiDomainException $exception) {
            return $this->backWithDomainError($exception);
        }

        return redirect()
            ->route('portal.upgrades')
            ->with('success', 'Upgrade request submitted.');
    }

    public function destroy(Request $request, UpgradeRequest $upgradeRequest)
    {
        $this->authorize('delete', $upgradeRequest);

        try {
            $this->upgradeRequests->cancel($request->member(), $upgradeRequest);
        } catch (ApiDomainException $exception) {
            return $this->backWithDomainError($exception);
        }

        return redirect()
            ->route('portal.upgrades')
            ->with('success', 'Request cancelled.');
    }
}
