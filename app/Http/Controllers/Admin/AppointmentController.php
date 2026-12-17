<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\CustomerWorkspaceController;
use App\Http\Requests\AssignAppointmentRequest;
use App\Http\Requests\CancelAppointmentRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\Role;
use App\Models\User;
use App\Services\AppointmentService;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    protected AppointmentService $appointmentService;

    public function __construct(AppointmentService $appointmentService)
    {
        parent::__construct($appointmentService);
        $this->appointmentService = $appointmentService;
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
            'type' => ['nullable', 'string', 'max:30'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'appointment' => ['nullable', 'integer', 'min:1'],
        ]);

        $appointmentId = isset($filters['appointment']) ? (int) $filters['appointment'] : null;
        unset($filters['appointment']);

        $listing = $this->appointmentService->getAdminListing($filters, $appointmentId);

        return view('admin.appointments.index', [
            'appointments' => $listing['appointments'],
            'statuses' => $listing['statuses'],
            'appointmentTypes' => $listing['appointmentTypes'],
            'agents' => $listing['agents'],
            'statistics' => $listing['statistics'],
            'selectedAppointment' => $listing['selectedAppointment'],
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'agent_id' => $filters['agent_id'] ?? '',
                'type' => $filters['type'] ?? '',
                'date' => $filters['date'] ?? '',
            ],
            'roleSlug' => $roleSlug,
        ]);
    }

    public function create(Request $request, string $roleSlug): View
    {
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        if ($activeRole?->name !== 'Admin') {
            return app(CustomerWorkspaceController::class)->appointments($request, $roleSlug);
        }

        $this->authorize('viewAny', Appointment::class);

        return view('admin.appointments.create', [
            ...$this->appointmentService->getCreateFormData(),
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

    public function storeAppointment(StoreAppointmentRequest $request, string $roleSlug): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->appointmentService->createAppointment($request->validated(), $user);

        return redirect()
            ->route('role.appointments.index', ['roleSlug' => $roleSlug])
            ->with('status', 'Appointment created successfully.');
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

    public function edit(Request $request, string $roleSlug, int $appointment): View
    {
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        abort_unless($activeRole?->name === 'Admin', 403);

        $formData = $this->appointmentService->getEditFormData($appointment);
        $this->authorize('update', $formData['appointment']);

        return view('admin.appointments.edit', [
            ...$formData,
            'roleSlug' => $roleSlug,
        ]);
    }

    public function updateAppointment(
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
}
