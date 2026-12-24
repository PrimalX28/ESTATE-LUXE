<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelCustomerAppointmentRequest;
use App\Http\Requests\RespondToCustomerCounterProposalRequest;
use App\Http\Requests\RespondToAppointmentProposalRequest;
use App\Http\Requests\StoreCustomerViewingRequest;
use App\Http\Requests\StoreCustomerRescheduleRequest;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentService;
use App\Support\CustomerRole;
use App\Support\ReCaptcha;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class CustomerAppointmentController extends Controller
{
    public function __construct(private readonly AppointmentService $appointmentService)
    {
        parent::__construct($appointmentService);
    }

    public function listing(Request $request, string $roleSlug): View
    {
        $this->ensureCustomer($request);
        $this->authorize('viewAnyAsCustomer', Appointment::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    Appointment::STATUS_REQUESTED,
                    Appointment::STATUS_ASSIGNED,
                    Appointment::STATUS_PENDING_CONFIRMATION,
                    Appointment::STATUS_CONFIRMED,
                    Appointment::STATUS_CANCELLATION_PENDING,
                    Appointment::STATUS_IN_PROGRESS,
                    Appointment::STATUS_COMPLETED,
                    Appointment::STATUS_REJECTED,
                    Appointment::STATUS_CANCELLED,
                    Appointment::STATUS_RESCHEDULED,
                    Appointment::STATUS_NO_SHOW,
                ]),
            ],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $listing = $this->appointmentService->getCustomerListing($request->user(), $filters);

        $normalizedFilters = [
            'search' => $filters['search'] ?? '',
            'status' => $filters['status'] ?? '',
            'date' => $filters['date'] ?? '',
        ];

        return view('customer.appointments.index', [
            'appointments' => $listing['appointments'],
            'statuses' => $listing['statuses'],
            'filters' => $normalizedFilters,
            'hasFilters' => collect($normalizedFilters)
                ->contains(fn ($value): bool => $value !== null && $value !== ''),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function details(Request $request, string $roleSlug, int $appointment): View
    {
        $this->ensureCustomer($request);
        $this->authorize('viewAnyAsCustomer', Appointment::class);

        $appointmentDetails = $this->appointmentService->getCustomerAppointmentDetails(
            $request->user(),
            $appointment
        );

        $this->authorize('viewAsCustomer', $appointmentDetails);

        return view('customer.appointments.show', [
            'appointment' => $appointmentDetails,
            'roleSlug' => $roleSlug,
        ]);
    }

    public function storeViewingRequest(
        StoreCustomerViewingRequest $request,
        string $roleSlug
    ): RedirectResponse {
        if (! ReCaptcha::verifySubmission(
            $request->input('recaptcha_token'),
            'customer_appointment'
        )) {
            throw ValidationException::withMessages([
                'recaptcha_token' => 'Security verification failed. Please try again.',
            ]);
        }

        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        $appointment = $this->appointmentService->createStandaloneViewingRequest(
            $customer,
            $request->validated()
        );

        return redirect()
            ->route('role.customer-appointments.index', ['roleSlug' => $roleSlug])
            ->with(
                'status',
                $appointment->status === Appointment::STATUS_ASSIGNED
                    ? "Viewing request submitted. The property's assigned Agent will review it."
                    : 'Viewing request submitted. An Admin will assign an Agent to the property before it is reviewed.'
            );
    }

    public function availability(Request $request, string $roleSlug, int $property): JsonResponse
    {
        $this->ensureCustomer($request);
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        return response()->json(
            $this->appointmentService->getCustomerViewingSlots(
                $customer,
                $property,
                $validated['date']
            )
        );
    }

    public function rescheduleAvailability(
        Request $request,
        string $roleSlug,
        int $appointment
    ): JsonResponse {
        $this->ensureCustomer($request);
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        return response()->json(
            $this->appointmentService->getCustomerRescheduleSlots(
                $customer,
                $appointment,
                $validated['date']
            )
        );
    }

    public function cancel(
        CancelCustomerAppointmentRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $this->ensureCustomer($request);
        $this->authorize('viewAnyAsCustomer', Appointment::class);

        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        $this->appointmentService->cancelCustomerAppointment(
            $customer,
            $appointment,
            (string) $request->validated()['reason']
        );

        return redirect()
            ->route('role.customer-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Your cancellation request has been sent for review.');
    }

    public function storeRescheduleRequest(
        StoreCustomerRescheduleRequest $request,
        string $roleSlug,
        int $appointment
    ): RedirectResponse {
        $this->ensureCustomer($request);
        $this->authorize('viewAnyAsCustomer', Appointment::class);

        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        $this->appointmentService->createCustomerRescheduleRequest(
            $customer,
            $appointment,
            $request->validated()
        );

        return redirect()
            ->route('role.customer-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with('status', 'Reschedule request sent to your Agent.');
    }

    public function respondToProposal(
        RespondToAppointmentProposalRequest $request,
        string $roleSlug,
        int $appointment,
        int $proposal
    ): RedirectResponse {
        $this->ensureCustomer($request);
        $this->authorize('viewAnyAsCustomer', Appointment::class);

        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        $decision = (string) $request->validated()['decision'];
        $this->appointmentService->respondToAppointmentProposal(
            $customer,
            $appointment,
            $proposal,
            $decision
        );

        return redirect()
            ->route('role.customer-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with(
                'status',
                $decision === 'accepted'
                    ? 'Appointment proposal accepted.'
                    : 'Appointment proposal declined.'
            );
    }

    public function respondToCounterProposal(
        RespondToCustomerCounterProposalRequest $request,
        string $roleSlug,
        int $appointment,
        int $proposal
    ): RedirectResponse {
        $this->ensureCustomer($request);
        $this->authorize('viewAnyAsCustomer', Appointment::class);

        $customer = $request->user();
        abort_unless($customer instanceof User, 403);
        $validated = $request->validated();

        $this->appointmentService->respondToAgentRescheduleCounterProposal(
            $customer,
            $appointment,
            $proposal,
            $validated
        );

        return redirect()
            ->route('role.customer-appointments.show', [
                'roleSlug' => $roleSlug,
                'appointment' => $appointment,
            ])
            ->with(
                'status',
                $validated['decision'] === 'accepted'
                    ? 'Counter-proposed appointment time accepted.'
                    : 'Counter-proposal declined.'
            );
    }

    private function ensureCustomer(Request $request): void
    {
        abort_unless($request->user()?->hasRole(CustomerRole::NAME), 403);

        $activeRole = $request->attributes->get('activeRole');

        abort_unless($activeRole?->name === CustomerRole::NAME, 403);
    }
}
