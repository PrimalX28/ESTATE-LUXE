<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListAppNotificationsRequest;
use App\Models\AppNotification;
use App\Models\User;
use App\Services\AppNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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

    public function unreadCount(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        return response()->json([
            'unread_count' => $this->appNotificationService->unreadCountForUser($user),
        ]);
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

    public function center(ListAppNotificationsRequest $request, string $roleSlug): View
    {
        $user = $this->authenticatedUser($request);

        $perPage = (int) ($request->validated('per_page') ?? 15);
        $state = (string) $request->validated('state', 'all');

        return view('notifications.index', [
            'notifications' => $this->appNotificationService->listForUser($user, $perPage, $state),
            'unreadCount' => $this->appNotificationService->unreadCountForUser($user),
            'state' => $state,
            'roleSlug' => $roleSlug,
        ]);
    }

    public function markAsReadPage(Request $request, string $roleSlug, int $notification): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $this->appNotificationService->markAsRead($user, $notification);

        return $this->redirectToCenter($request, $roleSlug);
    }

    public function markAllAsReadPage(Request $request, string $roleSlug): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $this->appNotificationService->markAllAsRead($user);

        return $this->redirectToCenter($request, $roleSlug);
    }

    private function redirectToCenter(Request $request, string $roleSlug): RedirectResponse
    {
        $state = $request->input('state');

        if (! is_string($state) || ! in_array($state, ['all', 'unread', 'read'], true)) {
            $state = 'all';
        }

        $parameters = [
            'roleSlug' => $roleSlug,
            'state' => $state,
        ];

        $page = $request->integer('page');

        if ($page > 0) {
            $parameters['page'] = $page;
        }

        return redirect()->route('role.notifications.index', $parameters);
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
