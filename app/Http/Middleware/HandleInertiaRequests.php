<?php

namespace App\Http\Middleware;

use App\Models\AppNotification;
use App\Services\FeatureFlagService;
use App\Support\PortalTheme;
use App\Support\SiteBranding;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $member = $request->user()?->member;
        $member?->loadMissing('badge');

        $featureFlags = $member !== null
            ? app(FeatureFlagService::class)->resolvedForMember($member)
            : [];

        return array_merge(parent::share($request), [
            'name' => SiteBranding::name(),
            'siteBranding' => SiteBranding::toInertiaArray(),
            'locale' => app()->getLocale(),
            'supportedLocales' => ['en', 'es'],
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
            ],
            'member' => $member?->toApiArray(),
            'featureFlags' => $featureFlags,
            'portalTheme' => PortalTheme::toInertiaArray($member, $featureFlags),
            'unreadNotificationCount' => $member !== null
                ? AppNotification::query()
                    ->where('member_id', $member->id)
                    ->where('read', false)
                    ->count()
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
