<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\MarkNotificationReadRequest;
use App\Models\AppNotification;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $items = $this->notifications
            ->listForMember($request->member())
            ->map(fn (AppNotification $notification) => $notification->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($items);
    }

    public function update(
        MarkNotificationReadRequest $request,
        AppNotification $notification,
    ): JsonResponse {
        $member = $request->member();

        if ($notification->member_id !== $member->id) {
            return ApiResponse::error('Notification not found.', 'NOT_FOUND', 404);
        }

        if ($request->boolean('read', true)) {
            $notification = $this->notifications->markRead($member, $notification);
        }

        return ApiResponse::success($notification->toApiArray());
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->notifications->markAllRead($request->member());

        return ApiResponse::success(['ok' => true]);
    }
}
