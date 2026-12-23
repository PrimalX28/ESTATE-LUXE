<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListAppNotificationsRequest;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
        $this->hydrateAppointmentDetails($notifications, $user);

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
        $notifications = $this->appNotificationService->listForUser($user, $perPage, $state);
        $this->hydrateAppointmentDetails($notifications, $user);

        return view('notifications.index', [
            'notifications' => $notifications,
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

    private function hydrateAppointmentDetails(LengthAwarePaginator $notifications, User $user): void
    {
        $items = $notifications->getCollection();
        $appointmentIds = $items
            ->filter(fn (AppNotification $notification): bool =>
                str_starts_with($notification->type, 'appointment.'))
            ->map(fn (AppNotification $notification): int|false =>
                filter_var($notification->data['appointment_id'] ?? null, FILTER_VALIDATE_INT))
            ->filter(fn (int|false $id): bool => is_int($id) && $id > 0)
            ->unique()
            ->values();

        if ($appointmentIds->isEmpty()) {
            return;
        }

        $appointments = Appointment::query()
            ->with([
                'activeAssignment.agent',
                'customer',
                'inquiry.customer',
                'inquiry.propertyListing.property',
                'property',
                'property.activeAssignment.agent',
            ])
            ->whereIn('id', $appointmentIds)
            ->get()
            ->keyBy('id');

        foreach ($items as $notification) {
            if (! str_starts_with($notification->type, 'appointment.')) {
                continue;
            }

            $appointmentId = filter_var(
                $notification->data['appointment_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            $appointment = is_int($appointmentId) ? $appointments->get($appointmentId) : null;

            if (
                ! $appointment instanceof Appointment
                || ! $user->can('view', $appointment)
                    && ! $user->can('viewAsAgent', $appointment)
                    && ! $user->can('viewAsCustomer', $appointment)
            ) {
                continue;
            }

            $data = $notification->data ?? [];
            unset($data['appointment_id'], $data['inquiry_id'], $data['agent_id']);

            $details = [
                'appointment_type' => Str::headline($appointment->appointment_type),
                'scheduled_at' => $appointment->scheduled_at?->format('l, M j, Y \a\t g:i A')
                    ?? 'Not scheduled',
                'duration_minutes' => $appointment->duration_minutes !== null
                    ? $appointment->duration_minutes.' minutes'
                    : 'Not specified',
                'location' => $appointment->location ?: 'To be confirmed',
                'status' => Str::headline($appointment->status),
                'customer' => $appointment->customerForDisplay()?->name,
                'property' => $appointment->propertyForDisplay()?->title,
                'agent' => $appointment->assignedAgent()?->name,
            ];

            $data = array_merge($details, $data);

            if (isset($data['appointment_type'])) {
                $data['appointment_type'] = Str::headline((string) $data['appointment_type']);
            }
            if (isset($data['duration_minutes']) && is_numeric($data['duration_minutes'])) {
                $data['duration_minutes'] .= ' minutes';
            }
            if (isset($data['status']) && is_string($data['status'])) {
                $data['status'] = Str::headline($data['status']);
            }

            $notification->setAttribute('data', array_filter(
                $data,
                static fn (mixed $value): bool => $value !== null
            ));
        }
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
