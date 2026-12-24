<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\CustomerWorkspaceController;
use App\Http\Requests\AssignAppointmentRequest;
use App\Http\Requests\CancelAppointmentRequest;
use App\Http\Requests\RespondToAppointmentCancellationRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\Role;
use App\Models\User;
use App\Services\AppointmentService;
use App\Services\PropertyService;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    protected AppointmentService $appointmentService;

    protected PropertyService $propertyService;

    public function __construct(
        AppointmentService $appointmentService,
        PropertyService $propertyService
    ) {
        parent::__construct($appointmentService);
        $this->appointmentService = $appointmentService;
        $this->propertyService = $propertyService;
    }

    public function management(Request $request, string $roleSlug): View
    {
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        if ($activeRole?->name !== 'Admin') {
            return app(CustomerWorkspaceController::class)->appointments($request, $roleSlug);
        }

        $this->authorize('viewAny', Appointment::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:30'],
            'agent_id' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'appointment' => ['nullable', 'integer', 'min:1'],
        ]);

        $appointmentId = isset($filters['appointment']) ? (int) $filters['appointment'] : null;
        unset($filters['appointment']);

        $listing = $this->appointmentService->getAdminListing($filters, $appointmentId);

        return view('admin.appointments.index', [
            'appointments' => $listing['appointments'],
            'statuses' => $listing['statuses'],
            'agents' => $listing['agents'],
            'statistics' => $listing['statistics'],
            'selectedAppointment' => $listing['selectedAppointment'],
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'agent_id' => $filters['agent_id'] ?? '',
                'date' => $filters['date'] ?? '',
            ],
            'roleSlug' => $roleSlug,
        ]);
    }

    public function show($roleSlug, $appointmentId = null): View
    {
        $request = request();
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        abort_unless($activeRole?->name === 'Admin', 403);
        abort_if($appointmentId === null, 404);

        $appointment = $this->appointmentService->getAppointmentDetails((int) $appointmentId);
        $this->authorize('view', $appointment);

        return view('admin.appointments.show', [
            'appointment' => $appointment,
            'agents' => $this->appointmentService->getAssignableAgents(),
            'roleSlug' => (string) $roleSlug,
        ]);
    }

    public function edit($roleSlug, $appointmentId = null): View
    {
        $request = request();
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        abort_unless($activeRole?->name === 'Admin', 403);
        abort_if($appointmentId === null, 404);

        $formData = $this->appointmentService->getEditFormData((int) $appointmentId);
        $this->authorize('updateSchedule', $formData['appointment']);

        return view('admin.appointments.edit', $formData + [
            'roleSlug' => (string) $roleSlug,
        ]);
    }

    public function availability(
        Request $request,
        string $roleSlug,
        int $appointment
    ): JsonResponse {
        $activeRole = $request->attributes->get('activeRole');
        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        abort_unless($activeRole?->name === 'Admin', 403);

        $appointmentModel = $this->appointmentService->getAppointmentDetails($appointment);
        $this->authorize('updateSchedule', $appointmentModel);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:480'],
        ]);

        return response()->json(
            $this->appointmentService->getAdminAppointmentSlots(
                $appointmentModel,
                $validated['date'],
                (int) $validated['duration_minutes']
            )
        );
    }

    public function updateDetails(
        UpdateAppointmentRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->appointmentService->updateAppointment(
            $appointment,
            $request->validated(),
            $user
        );

        return redirect()
            ->route('role.appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Appointment updated successfully.');
    }

    public function assignAgent(
        AssignAppointmentRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->appointmentService->assignAgentToAppointment(
            $appointment,
            (int) $request->validated()['agent_id'],
            $user
        );

        return redirect()
            ->route('role.appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Agent assigned to appointment.');
    }

    public function assignPropertyAgent(
        Request $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $appointmentModel = $this->appointmentService->getAppointmentDetails($appointment);
        $this->authorize('update', $appointmentModel);
        abort_unless($appointmentModel->property_id !== null, 404);

        if (! in_array($appointmentModel->status, [
            Appointment::STATUS_REQUESTED,
            Appointment::STATUS_ASSIGNED,
            Appointment::STATUS_PENDING_CONFIRMATION,
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_RESCHEDULED,
            Appointment::STATUS_IN_PROGRESS,
        ], true)) {
            throw ValidationException::withMessages([
                'agent_id' => 'This appointment can no longer be assigned.',
            ]);
        }

        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $this->propertyService->assignAgent(
            (int) $appointmentModel->property_id,
            (int) $validated['agent_id']
        );

        return redirect()
            ->route('role.appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Agent assigned to the property and its viewing requests.');
    }

    public function cancelAppointment(
        CancelAppointmentRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->appointmentService->cancelAppointment(
            $appointment,
            (string) $request->validated()['reason'],
            $user
        );

        return redirect()
            ->route('role.appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Appointment cancelled successfully.');
    }

    public function respondToCancellationRequest(
        RespondToAppointmentCancellationRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $validated = $request->validated();

        $this->appointmentService->respondToCustomerCancellationRequest(
            $user,
            $appointment,
            (string) $validated['decision'],
            (string) $validated['reason']
        );

        return redirect()
            ->route('role.appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with(
                'status',
                $validated['decision'] === 'approved'
                    ? 'Cancellation request approved.'
                    : 'Cancellation request rejected; the appointment is active again.'
            );
    }
}
