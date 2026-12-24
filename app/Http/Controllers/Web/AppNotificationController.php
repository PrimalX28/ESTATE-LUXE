<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListAppNotificationsRequest;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\Property;
use App\Models\User;
use App\Services\AppNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $this->hydratePropertyNotificationDetails($notifications->getCollection());
        $this->hydrateInquiryAssignmentDetails($notifications->getCollection());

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
        $this->hydratePropertyNotificationDetails(collect([$appNotification]));
        $this->hydrateInquiryAssignmentDetails(collect([$appNotification]));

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
        $this->hydratePropertyNotificationDetails($notifications->getCollection());
        $this->hydrateInquiryAssignmentDetails($notifications->getCollection());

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

    private function hydratePropertyNotificationDetails(Collection $notifications): void
    {
        $items = $notifications
            ->filter(fn (mixed $notification): bool =>
                $notification instanceof AppNotification
                && in_array($notification->type, [
                    'property.assigned',
                    'property.reassigned',
                    'property.deleted',
                ], true))
            ->values();

        if ($items->isEmpty()) {
            return;
        }

        $propertyIds = $items
            ->map(fn (AppNotification $notification): int|false =>
                filter_var($notification->data['property_id'] ?? null, FILTER_VALIDATE_INT))
            ->filter(fn (int|false $id): bool => is_int($id) && $id > 0)
            ->unique()
            ->values();
        $agentIds = $items
            ->flatMap(fn (AppNotification $notification): array => [
                filter_var($notification->data['agent_id'] ?? null, FILTER_VALIDATE_INT),
                filter_var($notification->data['previous_agent_id'] ?? null, FILTER_VALIDATE_INT),
            ])
            ->filter(fn (int|false $id): bool => is_int($id) && $id > 0)
            ->unique()
            ->values();

        $properties = Property::query()
            ->withTrashed()
            ->with([
                'address.ward.township.district.stateRegion.country',
                'category',
                'owner',
                'propertyType',
            ])
            ->whereIn('id', $propertyIds)
            ->get()
            ->keyBy('id');
        $agents = User::query()
            ->whereIn('id', $agentIds)
            ->get()
            ->keyBy('id');

        foreach ($items as $notification) {
            $data = $notification->data ?? [];
            $propertyId = filter_var($data['property_id'] ?? null, FILTER_VALIDATE_INT);
            $agentId = filter_var($data['agent_id'] ?? null, FILTER_VALIDATE_INT);
            $previousAgentId = filter_var($data['previous_agent_id'] ?? null, FILTER_VALIDATE_INT);
            $property = is_int($propertyId) ? $properties->get($propertyId) : null;
            $agent = is_int($agentId) ? $agents->get($agentId) : null;
            $previousAgent = is_int($previousAgentId) ? $agents->get($previousAgentId) : null;

            unset($data['property_id'], $data['agent_id'], $data['previous_agent_id']);

            $details = [
                'property' => $property?->title ?: 'Property details unavailable',
                'property_reference' => $property?->property_code,
                'property_address' => $property?->address?->formattedLocation(),
                'property_category' => $property?->category?->name,
                'property_type' => $property?->propertyType?->name,
                'property_owner' => $property?->owner?->name,
                'bedrooms' => $property?->bedrooms !== null
                    ? (string) $property->bedrooms
                    : null,
                'bathrooms' => $property?->bathrooms !== null
                    ? (string) $property->bathrooms
                    : null,
                'garage_spaces' => $property?->garage_spaces !== null
                    ? (string) $property->garage_spaces
                    : null,
                'land_area' => $property?->land_area !== null
                    ? trim((string) $property->land_area.' '.Str::headline((string) $property->land_area_unit))
                    : null,
                'floor_area' => $property?->floor_area !== null
                    ? trim((string) $property->floor_area.' '.Str::headline((string) $property->floor_area_unit))
                    : null,
                'approval_status' => $property?->approval_status
                    ? Str::headline($property->approval_status)
                    : null,
                'deleted_at' => $notification->type === 'property.deleted'
                    ? $property?->deleted_at?->format('M j, Y g:i A')
                    : null,
                'assigned_agent' => $agent?->name ?: 'Agent details unavailable',
                'previous_agent' => $previousAgent?->name,
            ];

            $notification->setAttribute('data', array_filter(
                array_merge($data, $details),
                static fn (mixed $value): bool => $value !== null && $value !== ''
            ));
        }
    }

    private function hydrateInquiryAssignmentDetails(Collection $notifications): void
    {
        $items = $notifications
            ->filter(fn (mixed $notification): bool =>
                $notification instanceof AppNotification
                && in_array($notification->type, ['inquiry.assigned', 'inquiry.reassigned'], true))
            ->values();

        if ($items->isEmpty()) {
            return;
        }

        $inquiryIds = $items
            ->map(fn (AppNotification $notification): int|false =>
                filter_var($notification->data['inquiry_id'] ?? null, FILTER_VALIDATE_INT))
            ->filter(fn (int|false $id): bool => is_int($id) && $id > 0)
            ->unique()
            ->values();
        $assignmentIds = $items
            ->map(fn (AppNotification $notification): int|false =>
                filter_var($notification->data['assignment_id'] ?? null, FILTER_VALIDATE_INT))
            ->filter(fn (int|false $id): bool => is_int($id) && $id > 0)
            ->unique()
            ->values();
        $agentIds = $items
            ->flatMap(fn (AppNotification $notification): array => [
                filter_var($notification->data['agent_id'] ?? null, FILTER_VALIDATE_INT),
                filter_var($notification->data['previous_agent_id'] ?? null, FILTER_VALIDATE_INT),
            ])
            ->filter(fn (int|false $id): bool => is_int($id) && $id > 0)
            ->unique()
            ->values();

        $inquiries = Inquiry::query()
            ->with([
                'customer',
                'propertyListing.property.address.ward.township.district.stateRegion.country',
                'currentAssignment.agent',
            ])
            ->whereIn('id', $inquiryIds)
            ->get()
            ->keyBy('id');
        $assignments = InquiryAssignment::query()
            ->with('agent')
            ->whereIn('id', $assignmentIds)
            ->get()
            ->keyBy('id');
        $agents = User::query()
            ->whereIn('id', $agentIds)
            ->get()
            ->keyBy('id');

        foreach ($items as $notification) {
            $data = $notification->data ?? [];
            $inquiryId = filter_var($data['inquiry_id'] ?? null, FILTER_VALIDATE_INT);
            $assignmentId = filter_var($data['assignment_id'] ?? null, FILTER_VALIDATE_INT);
            $agentId = filter_var($data['agent_id'] ?? null, FILTER_VALIDATE_INT);
            $previousAgentId = filter_var($data['previous_agent_id'] ?? null, FILTER_VALIDATE_INT);
            $inquiry = is_int($inquiryId) ? $inquiries->get($inquiryId) : null;
            $assignment = is_int($assignmentId) ? $assignments->get($assignmentId) : null;
            $assignedAgent = is_int($agentId) ? $agents->get($agentId) : null;
            $previousAgent = is_int($previousAgentId) ? $agents->get($previousAgentId) : null;

            if (
                $assignment instanceof InquiryAssignment
                && $inquiry instanceof Inquiry
                && (int) $assignment->inquiry_id === (int) $inquiry->getKey()
            ) {
                $assignedAgent ??= $assignment->agent;
            }

            $assignedAgent ??= $inquiry?->currentAssignment?->agent;
            $property = $inquiry?->propertyListing?->property;

            unset(
                $data['inquiry_id'],
                $data['assignment_id'],
                $data['property_id'],
                $data['agent_id'],
                $data['previous_agent_id']
            );

            $details = [
                'inquiry_subject' => $inquiry?->subject,
                'inquiry_status' => $inquiry?->status
                    ? Str::headline($inquiry->status)
                    : null,
                'customer' => $inquiry?->customer?->name,
                'property' => $property?->title,
                'property_reference' => $property?->property_code,
                'property_address' => $property?->address?->formattedLocation(),
                'assigned_agent' => $assignedAgent?->name,
                'previous_agent' => $previousAgent?->name,
            ];

            $notification->setAttribute('data', array_filter(
                array_merge($data, $details),
                static fn (mixed $value): bool => $value !== null && $value !== ''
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
