<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDealRequest;
use App\Http\Requests\UpdateDealRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\DealService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DealController extends Controller
{
    public function __construct(DealService $dealService)
    {
        parent::__construct($dealService);
    }

    public function management(Request $request, string $roleSlug): View
    {
        $this->ensureActiveRole($request, 'Admin');

        $filters = $this->validatedFilters($request);

        $perPage = (int) ($filters['per_page'] ?? 10);
        unset($filters['per_page']);

        return view('admin.deal_management', [
            'deals' => $this->dealService()->getPaginatedDealsForAdmin($filters, $perPage),
            'filters' => $this->normalizedFilters($filters, $perPage),
            'agents' => User::role('Agent')
                ->orderBy('name')
                ->get(['id', 'name']),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function create(Request $request, string $roleSlug): View
    {
        $this->ensureActiveRole($request, 'Admin');

        return view('admin.deal_create', [
            'eligibleInquiries' => $this->dealService()->getEligibleInquiriesForDealCreation(),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function createAgent(Request $request, string $roleSlug): View
    {
        $agent = $this->ensureActiveAgent($request);

        return view('agent.deal_create', [
            'eligibleInquiries' => $this->dealService()->getEligibleInquiriesForDealCreation(
                (int) $agent->getKey()
            ),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function agentListing(Request $request, string $roleSlug): View
    {
        $agent = $this->ensureActiveAgent($request);

        $filters = $this->validatedFilters($request);
        $perPage = (int) ($filters['per_page'] ?? 10);
        unset($filters['per_page']);

        return view('agent.deal_management', [
            'deals' => $this->dealService()->getPaginatedDealsForAgent(
                (int) $agent->getKey(),
                $filters,
                $perPage
            ),
            'filters' => $this->normalizedFilters($filters, $perPage),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function customerListing(Request $request, string $roleSlug): View
    {
        $customer = $this->ensureActiveCustomer($request);

        $filters = $this->validatedFilters($request);
        $perPage = (int) ($filters['per_page'] ?? 10);
        unset($filters['per_page']);

        return view('customer.deal_management', [
            'deals' => $this->dealService()->getPaginatedDealsForCustomer(
                (int) $customer->getKey(),
                $filters,
                $perPage
            ),
            'filters' => $this->normalizedFilters($filters, $perPage),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function show($id): View
    {
        $request = request();
        $roleSlug = (string) $request->route('roleSlug');
        $deal = (int) $request->route('deal');
        $role = $this->resolveActiveRole($request);

        if ($role === 'Admin') {
            $this->ensureActiveRole($request, 'Admin');
        } elseif ($role === 'Agent') {
            $this->ensureActiveAgent($request);
        } elseif ($role === CustomerRole::NAME) {
            $this->ensureActiveCustomer($request);
        } else {
            abort(403);
        }

        $dealModel = $this->dealService()->findById($deal);

        abort_if($dealModel === null, 404);

        return view('deals.show', [
            'deal' => $dealModel,
            'roleSlug' => $roleSlug,
            'role' => $role,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $role = $this->resolveActiveRole($request);

        if ($role === 'Admin') {
            $this->ensureActiveRole($request, 'Admin');
        } elseif ($role === 'Agent') {
            $this->ensureActiveAgent($request);
        } else {
            abort(403);
        }

        $dealRequest = app(StoreDealRequest::class);
        $this->dealService()->create($dealRequest->validated());

        return redirect()
            ->back()
            ->with('success', 'Deal created successfully.');
    }

    public function update(Request $request): RedirectResponse
    {
        $dealRequest = app(UpdateDealRequest::class);
        $deal = (int) $request->route('deal');
        $role = $this->resolveActiveRole($request);

        if ($role === 'Agent') {
            $this->ensureActiveAgent($request);
        } elseif ($role === 'Admin') {
            $this->ensureActiveRole($request, 'Admin');
        } else {
            abort(403);
        }

        $this->dealService()->update($deal, $dealRequest->validated());

        return redirect()
            ->back()
            ->with('success', 'Deal updated successfully.');
    }

    private function dealService(): DealService
    {
        return $this->service;
    }

    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [
                'nullable',
                'string',
                Rule::in(['ALL', 'pending', 'completed', 'cancelled']),
            ],
            'currency' => [
                'nullable',
                'string',
                Rule::in(['ALL', 'USD', 'MMK', 'SGD', 'THB']),
            ],
            'agent_id' => ['nullable', 'integer', 'min:1'],
            'inquiry_id' => ['nullable', 'integer', 'min:1'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ]);

        if (($filters['status'] ?? null) === 'ALL') {
            unset($filters['status']);
        }

        if (($filters['currency'] ?? null) === 'ALL') {
            unset($filters['currency']);
        }

        return $filters;
    }

    private function normalizedFilters(array $filters, int $perPage): array
    {
        return [
            'search' => $filters['search'] ?? '',
            'status' => $filters['status'] ?? 'ALL',
            'currency' => $filters['currency'] ?? 'ALL',
            'agent_id' => $filters['agent_id'] ?? '',
            'inquiry_id' => $filters['inquiry_id'] ?? '',
            'date_from' => $filters['date_from'] ?? '',
            'date_to' => $filters['date_to'] ?? '',
            'per_page' => $perPage,
        ];
    }

    private function resolveActiveRole(Request $request): string
    {
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        $role = $activeRole?->name;

        if (! in_array($role, ['Admin', 'Agent', CustomerRole::NAME], true)) {
            abort(403);
        }

        return $role;
    }

    private function ensureActiveRole(Request $request, string $roleName): void
    {
        abort_unless(
            $this->resolveActiveRole($request) === $roleName,
            403
        );
    }

    private function ensureActiveAgent(Request $request): User
    {
        $this->ensureActiveRole($request, 'Agent');

        $user = $request->user();
        abort_unless(
            $user instanceof User
            && (bool) $user->is_active
            && $user->hasRole('Agent', 'web'),
            403
        );

        return $user;
    }

    private function ensureActiveCustomer(Request $request): User
    {
        $this->ensureActiveRole($request, CustomerRole::NAME);

        $user = $request->user();
        abort_unless(
            $user instanceof User
            && (bool) $user->is_active
            && $user->hasRole(CustomerRole::NAME, 'web'),
            403
        );

        return $user;
    }
}
