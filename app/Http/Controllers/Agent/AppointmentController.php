<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelAppointmentRequest;
use App\Http\Requests\RejectAgentAppointmentRequest;
use App\Http\Requests\RespondToAppointmentCancellationRequest;
use App\Http\Requests\RespondToCustomerRescheduleRequest;
use App\Http\Requests\StoreAgentInquiryAppointmentRequest;
use App\Http\Requests\StoreAgentAppointmentProposalRequest;
use App\Http\Requests\UpdateAgentAppointmentStatusRequest;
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

    public function listing(Request $request, string $roleSlug): View
    {
        $agent = $this->resolveAuthenticatedAgent($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:30'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $listing = $this->appointmentService->getAgentListing($agent, $filters);
        $appointmentSummary = $this->appointmentService->getAgentAppointmentSummary($agent);

        return view('agent.appointments.index', [
            'appointments' => $listing['appointments'],
            'appointmentSummary' => $appointmentSummary,
            'statuses' => $listing['statuses'],
            'hasActiveFilters' => collect($filters)->filter(
                static fn ($value): bool => $value !== null && $value !== ''
            )->isNotEmpty(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'date' => $filters['date'] ?? '',
            ],
            'roleSlug' => $roleSlug,
        ]);
    }

    public function createFromInquiry(
        Request $request,
        string $roleSlug,
        int $inquiry
    ): View {
        $agent = $this->resolveAuthenticatedAgent($request);
        $inquiryModel = $this->appointmentService->getAgentAppointmentCreateInquiry(
            $agent,
            $inquiry
        );

        return view('agent.appointments.create', [
            'inquiry' => $inquiryModel,
            'roleSlug' => $roleSlug,
        ]);
    }

    public function storeFromInquiry(
        StoreAgentInquiryAppointmentRequest $request,
        string $roleSlug,
        int $inquiry
    ): RedirectResponse {
        $agent = $this->resolveAuthenticatedAgent($request);
        $appointment = $this->appointmentService->createAgentAppointment(
            $agent,
            $inquiry,
            $request->validated()
        );

        return redirect()
            ->route('role.agent-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment->getKey(),
            ])
            ->with('status', 'Appointment created successfully.');
    }

    public function details(Request $request, string $roleSlug, int $appointment): View
    {
        $agent = $this->resolveAuthenticatedAgent($request);

        $appointmentModel = $this->appointmentService->getAgentAppointmentDetails(
            $agent,
            $appointment
        );

        $this->authorize('viewAsAgent', $appointmentModel);

        return view('agent.appointments.show', [
            'appointment' => $appointmentModel,
            'roleSlug' => $roleSlug,
        ]);
    }

    public function updateStatus(
        UpdateAgentAppointmentStatusRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $agent = $this->resolveAuthenticatedAgent($request);

        $this->appointmentService->updateAgentAppointmentStatus(
            $agent,
            $appointment,
            (string) $request->validated()['status']
        );

        return redirect()
            ->route('role.agent-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Appointment status updated successfully.');
    }

    public function cancelAppointment(
        CancelAppointmentRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $agent = $this->resolveAuthenticatedAgent($request);

        $this->appointmentService->cancelAppointment(
            $appointment,
            (string) $request->validated()['reason'],
            $agent
        );

        return redirect()
            ->route('role.agent-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Appointment cancelled successfully.');
    }

    public function rejectRequest(
        RejectAgentAppointmentRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $agent = $this->resolveAuthenticatedAgent($request);

        $this->appointmentService->rejectAgentAppointmentRequest(
            $agent,
            $appointment,
            (string) $request->validated()['reason']
        );

        return redirect()
            ->route('role.agent-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Appointment request rejected.');
    }

    public function respondToCancellationRequest(
        RespondToAppointmentCancellationRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $agent = $this->resolveAuthenticatedAgent($request);
        $validated = $request->validated();

        $this->appointmentService->respondToCustomerCancellationRequest(
            $agent,
            $appointment,
            (string) $validated['decision'],
            (string) $validated['reason']
        );

        return redirect()
            ->route('role.agent-appointments.show', [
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

    public function proposeAlternative(
        StoreAgentAppointmentProposalRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $agent = $this->resolveAuthenticatedAgent($request);

        $this->appointmentService->proposeAlternativeAppointmentTime(
            $agent,
            $appointment,
            $request->validated()
        );

        return redirect()
            ->route('role.agent-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Alternative appointment time sent to the Customer.');
    }

    public function respondToCustomerRescheduleRequest(
        RespondToCustomerRescheduleRequest $request,
        string $roleSlug,
        int $appointment,
        int $proposal
    ): RedirectResponse {
        $agent = $this->resolveAuthenticatedAgent($request);
        $validated = $request->validated();

        $this->appointmentService->respondToCustomerRescheduleRequest(
            $agent,
            $appointment,
            $proposal,
            $validated
        );

        $message = match ($validated['decision']) {
            'accepted' => 'Customer reschedule request approved.',
            'declined' => 'Customer reschedule request rejected.',
            'countered' => 'Counter-proposal sent to the Customer.',
        };

        return redirect()
            ->route('role.agent-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', $message);
    }

    private function resolveAuthenticatedAgent(Request $request): User
    {
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        abort_unless($activeRole?->name === 'Agent', 403);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
