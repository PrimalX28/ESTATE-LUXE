<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmAgentInquiryAgreementRequest;
use App\Http\Requests\ConfirmCustomerInquiryAgreementRequest;
use App\Models\Appointment;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use App\Services\InquiryService;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InquiryController extends Controller
{
    public function __construct(InquiryService $inquiryService)
    {
        parent::__construct($inquiryService);
    }

    public function management(Request $request): View
    {
        $this->authorize('viewAny', Inquiry::class);

        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        $role = $activeRole?->name ?? 'guest';

        if (! in_array($role, ['Admin', 'Agent', 'Customer'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in([
                'ALL',
                'new',
                'in_progress',
                'waiting_for_customer',
                'closed',
            ])],
            'agent_id' => ['nullable', 'string', 'max:20'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ]);

        $agentId = $validated['agent_id'] ?? null;
        if ($agentId !== null && $agentId !== '' && ! in_array($agentId, ['ALL', 'UNASSIGNED'], true)) {
            $validatedAgentId = $request->validate([
                'agent_id' => [
                    'required',
                    'integer',
                    Rule::exists('users', 'id'),
                ],
            ])['agent_id'];

            $validated['agent_id'] = (string) $this->validateAgentId((int) $validatedAgentId);
        }

        $validated['per_page'] ??= 10;
        $perPage = (int) $validated['per_page'];
        $statistics = $this->service->getManagementStatisticsByRole($role);
        $agents = $role === 'Admin'
            ? $this->service->getAvailableAgents()
            : collect();

        $inquiries = $this->service->getPaginatedInquiriesByRole(
            $role,
            $validated,
            $perPage
        );

        $filters = [
            'search' => $validated['search'] ?? '',
            'status' => $validated['status'] ?? 'ALL',
            'agent_id' => $validated['agent_id'] ?? 'ALL',
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'per_page' => $perPage,
        ];

        if ($role === 'Customer') {
            $user = $request->user();
            $inquiryRows = $inquiries->getCollection();
            $inquiryIds = $inquiryRows->pluck('id')->all();
            $propertyIds = $inquiryRows
                ->map(fn (Inquiry $inquiry) => $inquiry->propertyListing?->property_id)
                ->filter()
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values();
            $eligiblePropertyIds = $propertyIds->isEmpty()
                ? []
                : array_fill_keys(
                    Property::query()
                        ->whereIn('id', $propertyIds)
                        ->where('approval_status', 'approved')
                        ->pluck('id')
                        ->map(fn ($id): int => (int) $id)
                        ->all(),
                    true
                );
            $activeInquiryIds = $inquiryIds === []
                ? []
                : array_fill_keys(
                    Appointment::query()
                        ->whereIn('inquiry_id', $inquiryIds)
                        ->whereIn('status', Appointment::ACTIVE_STATUSES)
                        ->pluck('inquiry_id')
                        ->map(fn ($id): int => (int) $id)
                        ->all(),
                    true
                );

            $inquiries = $inquiries->through(function (Inquiry $inquiry) use (
                $user,
                $eligiblePropertyIds,
                $activeInquiryIds
            ): array {
                $listing = $inquiry->propertyListing;
                $property = $listing?->property;

                return [
                    'id' => $inquiry->id,
                    'can_request_appointment' => $user !== null
                        && (int) $inquiry->customer_id === (int) $user->getKey()
                        && in_array((string) $inquiry->status, ['new', 'assigned', 'contacted'], true)
                        && $listing !== null
                        && strtolower((string) $listing->listing_status) === 'available'
                        && isset($eligiblePropertyIds[(int) $listing->property_id])
                        && ! isset($activeInquiryIds[(int) $inquiry->getKey()]),
                    'subject' => $inquiry->subject ?: 'Property inquiry',
                    'status' => $inquiry->status,
                    'source' => $inquiry->source,
                    'submitted_at' => $inquiry->created_at?->format('M j, Y'),
                    'property_title' => $property?->title,
                    'property_url' => null,
                    'purpose_label' => $listing?->purpose
                        ? (str_contains(strtolower($listing->purpose), 'rent') ? 'For rent' : 'For sale')
                        : null,
                    'price' => $listing?->price,
                    'currency' => $listing?->currency ?? 'MMK',
                    'agreed_amount' => $inquiry->agreed_amount,
                    'agreed_currency' => $inquiry->agreed_currency,
                    'customer_confirmation_recorded' => $inquiry->customer_agreed_at !== null,
                    'agent_confirmation_recorded' => $inquiry->agent_agreed_at !== null,
                    'agent_confirmation_valid' => $inquiry->agent_agreed_at !== null
                        && $inquiry->agent_agreed_assignment_id !== null
                        && (int) $inquiry->agent_agreed_assignment_id
                            === (int) $inquiry->currentAssignment?->getKey(),
                    'has_active_agent' => $inquiry->currentAssignment !== null,
                    'can_confirm_agreement' => $user?->can('confirmAgreementAsCustomer', $inquiry) ?? false,
                ];
            });

            return view('customer.inquiries.index', [
                'inquiries' => $inquiries,
                'statistics' => $statistics,
                'filters' => $filters,
            ]);
        }

        return view('admin.inquiry_management', [
            'inquiries' => $inquiries,
            'statistics' => $statistics,
            'agents' => $agents,
            'filters' => $filters,
            'activeRole' => $activeRole,
        ]);
    }

    public function show($id)
    {
        $activeRole = request()->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole(request()->user());
        }

        $role = $activeRole?->name ?? 'guest';

        if (! in_array($role, ['Admin', 'Agent', 'Customer'], true)) {
            abort(403);
        }

        $inquiryId = (int) request()->route('id');
        $inquiry = $this->service->findByIdForRole($inquiryId, $role);

        if ($role === 'Customer') {
            $roleSlug = request()->route('roleSlug')
                ?? AdminDashboardAccess::slugFor($activeRole);

            return redirect()
                ->route('role.inquiries.index', ['roleSlug' => $roleSlug]);
        }

        $messages = $this->service->getMessages($inquiryId);

        return view('admin.inquiry_management', [
            'inquiry' => $inquiry,
            'messages' => $messages,
            'activeRole' => $activeRole,
        ]);
    }

    public function assign(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'agent_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
            ],
        ]);

        $agentId = $this->validateAgentId((int) $validated['agent_id']);
        $inquiryId = (int) $request->route('id');
        $this->service->assignAgent($inquiryId, $agentId);

        return redirect()
            ->back()
            ->with('success', 'Inquiry agent assignment updated successfully.');
    }

    public function unassign($id): RedirectResponse
    {
        $inquiryId = (int) request()->route('id');
        $this->service->unassignAgent($inquiryId);

        return redirect()
            ->back()
            ->with('success', 'Inquiry agent assignment removed successfully.');
    }

    public function updateStatus(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    'new',
                    'in_progress',
                    'waiting_for_customer',
                    'closed',
                ]),
            ],
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        $inquiryId = (int) $request->route('id');
        $this->service->updateStatus(
            $inquiryId,
            $validated['status'],
            $validated['reason'] ?? null
        );

        return redirect()
            ->back()
            ->with('success', 'Inquiry status updated successfully.');
    }

    public function confirmAgreementAsCustomer(
        ConfirmCustomerInquiryAgreementRequest $request,
        string $roleSlug,
        $id
    ): RedirectResponse {
        $validated = $request->validated();

        $this->service->confirmAgreementAsCustomer(
            (int) $id,
            (string) $validated['agreed_amount'],
            $validated['agreed_currency']
        );

        return redirect()
            ->back()
            ->with('success', 'Your agreement confirmation was recorded.');
    }

    public function confirmAgreementAsAgent(
        ConfirmAgentInquiryAgreementRequest $request,
        string $roleSlug,
        $id
    ): RedirectResponse {
        $validated = $request->validated();

        $this->service->confirmAgreementAsAgent(
            (int) $id,
            (string) $validated['agreed_amount'],
            $validated['agreed_currency']
        );

        return redirect()
            ->back()
            ->with('success', 'Your agreement confirmation was recorded.');
    }

    public function sendMessage(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $inquiryId = (int) $request->route('id');
        $this->service->sendMessage($inquiryId, $validated['message']);

        return redirect()
            ->back()
            ->with('success', 'Message sent successfully.');
    }

    private function validateAgentId(int $agentId): int
    {
        $agent = User::find($agentId);

        if (! $agent instanceof User || ! $agent->hasRole('Agent')) {
            throw ValidationException::withMessages([
                'agent_id' => 'The selected user must have the Agent role.',
            ]);
        }

        return (int) $agent->getKey();
    }
}
