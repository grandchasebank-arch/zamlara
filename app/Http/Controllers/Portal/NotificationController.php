<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('dashboard');
        }

        $notifications = $this->notifications
            ->listForMember($request->member())
            ->map(fn (AppNotification $notification) => $notification->toApiArray())
            ->values()
            ->all();

        return response()->json([
            'notifications' => $notifications,
        ]);
    }

    public function update(Request $request, AppNotification $notification): JsonResponse|RedirectResponse
    {
        $member = $request->member();

        if ($notification->member_id !== $member->id) {
            abort(404);
        }

        $this->notifications->markRead($member, $notification);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $this->notifications->markAllRead($request->member());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }
}
