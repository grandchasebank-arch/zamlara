<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AccountCloseRequestStatus;
use App\Exceptions\ApiDomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreAccountCloseRequest;
use App\Models\AccountCloseRequest;
use App\Services\AccountCloseRequestService;
use App\Services\FeatureFlagService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountCloseRequestController extends Controller
{
    public function __construct(
        private AccountCloseRequestService $closeRequests,
        private FeatureFlagService $featureFlags,
    ) {}

    public function store(StoreAccountCloseRequest $request): RedirectResponse
    {
        $member = $request->user()?->member;

        if ($member === null) {
            return back()->withErrors(['portal' => 'No member profile is linked to this account.']);
        }

        try {
            $this->closeRequests->submit($member, $request->validated('note'));
        } catch (ApiDomainException $exception) {
            return back()->withErrors(['portal' => $exception->getMessage()]);
        }

        return back()->with('success', 'Your close-account request was sent to administrators.');
    }

    /**
     * Props helper for the password / security settings page.
     *
     * @return array{enabled: bool, pending: bool}
     */
    public static function pageProps(Request $request, FeatureFlagService $featureFlags): array
    {
        $member = $request->user()?->member;
        $enabled = $member !== null && $featureFlags->isEnabled('account_close_request', $member);
        $pending = false;

        if ($enabled && $member !== null) {
            $pending = AccountCloseRequest::query()
                ->where('member_id', $member->id)
                ->where('status', AccountCloseRequestStatus::Pending)
                ->exists();
        }

        return [
            'enabled' => $enabled,
            'pending' => $pending,
        ];
    }
}
