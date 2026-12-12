<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListAppNotificationsRequest;
use App\Models\AppNotification;
use App\Models\User;
use App\Services\AppNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppNotificationController extends Controller
{
    public function __construct(
        private readonly AppNotificationService $appNotificationService
    ) {}

    public function listing(ListAppNotificationsRequest $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $perPage = (int) ($request->validated('per_page') ?? 15);
        $notifications = $this->appNotificationService->listForUser($user, $perPage);

        $notifications->through(
            fn (AppNotification $notification): array => $this->notificationData($notification)
        );

        $response = $notifications->toArray();
        $response['unread_count'] = $this->appNotificationService->unreadCountForUser($user);

        return response()->json($response);
    }

    public function markAsRead(Request $request, int $notification): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $appNotification = $this->appNotificationService->markAsRead($user, $notification);

        return response()->json([
            'notification' => $this->notificationData($appNotification),
            'unread_count' => $this->appNotificationService->unreadCountForUser($user),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $updated = $this->appNotificationService->markAllAsRead($user);

        return response()->json([
            'updated' => $updated,
            'unread_count' => $this->appNotificationService->unreadCountForUser($user),
        ]);
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @return array{id: int, type: string, title: string, message: string, data: array|null, read_at: string|null, created_at: string|null}
     */
    private function notificationData(AppNotification $notification): array
    {
        return [
            'id' => (int) $notification->getKey(),
            'type' => $notification->type,
            'title' => $notification->title,
            'message' => $notification->message,
            'data' => $notification->data,
            'read_at' => $notification->read_at?->toISOString(),
            'created_at' => $notification->created_at?->toISOString(),
        ];
    }
}
