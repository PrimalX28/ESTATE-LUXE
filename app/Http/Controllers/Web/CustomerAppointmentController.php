<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Support\CustomerRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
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
                    Appointment::STATUS_PENDING,
                    Appointment::STATUS_CONFIRMED,
                    Appointment::STATUS_COMPLETED,
                    Appointment::STATUS_CANCELLED,
                    Appointment::STATUS_RESCHEDULED,
                ]),
            ],
            'type' => ['nullable', 'string', 'max:30'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $listing = $this->appointmentService->getCustomerListing($request->user(), $filters);

        $normalizedFilters = [
            'search' => $filters['search'] ?? '',
            'status' => $filters['status'] ?? '',
            'type' => $filters['type'] ?? '',
            'date' => $filters['date'] ?? '',
        ];

        return view('customer.appointments.index', [
            'appointments' => $listing['appointments'],
            'statuses' => $listing['statuses'],
            'appointmentTypes' => $listing['appointmentTypes'],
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

    private function ensureCustomer(Request $request): void
    {
        abort_unless($request->user()?->hasRole(CustomerRole::NAME), 403);

        $activeRole = $request->attributes->get('activeRole');

        abort_unless($activeRole?->name === CustomerRole::NAME, 403);
    }
}
