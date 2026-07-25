<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\FeatureFlagService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __construct(private FeatureFlagService $featureFlags) {}

    public function index(Request $request): Response
    {
        $member = $request->member();
        $flags = $member !== null
            ? $this->featureFlags->resolvedForMember($member)
            : [];

        $links = [];

        if ($member !== null) {
            $links[] = [
                'key' => 'profile',
                'title' => 'Profile',
                'description' => 'Name, photo, and membership details',
                'href' => '/profile',
                'icon' => 'user',
            ];
        }

        $links[] = [
            'key' => 'security',
            'title' => 'Login & security',
            'description' => 'Password and sign-in',
            'href' => '/settings/password',
            'icon' => 'shield',
        ];

        $links[] = [
            'key' => 'appearance',
            'title' => 'Appearance',
            'description' => 'Theme and display',
            'href' => '/settings/appearance',
            'icon' => 'sparkles',
        ];

        if ($member !== null && ! empty($flags['receipt_upload'])) {
            $links[] = [
                'key' => 'receipts',
                'title' => 'Upgrade proofs',
                'description' => 'Upload upgrade payment proof',
                'href' => '/receipts',
                'icon' => 'file-up',
            ];
        }

        return Inertia::render('portal/account', [
            'links' => $links,
        ]);
    }
}
