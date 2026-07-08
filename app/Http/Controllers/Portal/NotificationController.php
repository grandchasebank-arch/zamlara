<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): Response
    {
        $notifications = $this->notifications
            ->listForMember($request->member())
            ->map(fn (AppNotification $notification) => $notification->toApiArray())
            ->values()
            ->all();

        return Inertia::render('portal/notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function update(Request $request, AppNotification $notification)
    {
        $member = $request->member();

        if ($notification->member_id !== $member->id) {
            abort(404);
        }

        $this->notifications->markRead($member, $notification);

        return redirect()
            ->route('portal.notifications')
            ->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request)
    {
        $this->notifications->markAllRead($request->member());

        return redirect()
            ->route('portal.notifications')
            ->with('success', 'All notifications marked as read.');
    }
}
