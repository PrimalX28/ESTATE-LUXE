<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\UserManagementRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\users;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private users $userService) {}

    public function index(Request $request): View|Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => [
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->where('guard_name', 'web'),
            ],
            'verified' => ['nullable', 'in:verified,unverified'],
            'status' => ['nullable', 'in:active,inactive'],
            'sort' => [
                'nullable',
                Rule::in([
                    'name',
                    'email',
                    'email_verified_at',
                    'created_at',
                    'roles_count',
                ]),
            ],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $viewData = [
            'users' => $this->userService->paginateForAdministration($filters),
            'roles' => $request->ajax()
                ? collect()
                : $this->roleFilterOptions(),
            'filters' => $filters,
        ];

        return $request->ajax()
            ? response()->view('users.partials.results', $viewData)
            : view('users.index', $viewData);
    }


    public function management(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => [
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->where('guard_name', 'web'),
            ],
            'verified' => ['nullable', 'in:verified,unverified'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', Rule::in([8, 10, 15])],
            'sort' => [
                'nullable',
                Rule::in([
                    'name',
                    'email',
                    'email_verified_at',
                    'created_at',
                    'roles_count',
                ]),
            ],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $filters['per_page'] ??= 8;

        return view('admin.user_management', [
            'users' => $this->userService->paginateForAdministration($filters, true),
            'summary' => $this->userService->administrationSummaryCounts(),
            'canAssignAgentRole' => $this->canAssignAgentRole($request->user()),
            'roles' => $this->roleFilterOptions(),
            'filters' => $filters,
        ]);
    }


    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(UserManagementRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $this->userService->createForAdministration($request->validated());

        return redirect()
            ->route('role.users.index')
            ->with('success', 'User created.');
    }

    public function show(string $roleSlug, User $user): View
    {
        $this->authorize('view', $user);

        return view('users.show', [
            'user' => $this->userService->loadForAdministration($user),
        ]);
    }

    public function edit(string $roleSlug, User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user' => $this->userService->loadForAdministration($user),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(
        UserManagementRequest $request,
        string $roleSlug,
        User $user
    ): RedirectResponse {
        $this->authorize('update', $user);

        $this->userService->updateForAdministration(
            $user,
            $request->validated()
        );

        return redirect()
            ->route('role.users.show', ['user' => $user])
            ->with('success', 'User updated.');
    }

    public function activate(
        Request $request,
        string $roleSlug,
        User $user
    ): RedirectResponse {
        $this->authorize('activate', $user);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->userService->changeStatusForAdministration(
            $user,
            $request->user(),
            true,
            $validated['reason'] ?? null
        );

        return back()->with('success', 'User account activated.');
    }

    public function deactivate(
        Request $request,
        string $roleSlug,
        User $user
    ): RedirectResponse {
        $this->authorize('deactivate', $user);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->userService->changeStatusForAdministration(
            $user,
            $request->user(),
            false,
            $validated['reason'] ?? null
        );

        return back()->with('success', 'User account deactivated.');
    }

    public function assignAgent(
        Request $request,
        string $roleSlug,
        User $user
    ): RedirectResponse {
        $this->authorize('update', $user);

        $this->userService->promoteCustomerToAgent($user, $request->user());

        return back()->with('success', 'Customer assigned as an Agent.');
    }

    private function canAssignAgentRole(User $actor): bool
    {
        $agentRole = Role::query()
            ->where('guard_name', 'web')
            ->where('name', 'Agent')
            ->with('permissions:id')
            ->first();

        return $agentRole !== null
            && array_diff(
                $agentRole->permissions->modelKeys(),
                AdminDashboardAccess::permissionIdsUserCanGrant($actor)
            ) === [];
    }

    private function assignableRoles(): Collection
    {
        $permissionIds = AdminDashboardAccess::permissionIdsUserCanGrant(
            request()->user()
        );

        return Role::query()
            ->where('guard_name', 'web')
            ->whereDoesntHave(
                'permissions',
                fn ($query) => $query->whereNotIn(
                    'permissions.id',
                    $permissionIds
                )
            )
            ->withCount('permissions')
            ->orderBy('name')
            ->get();
    }

    private function roleFilterOptions(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['Admin', 'Agent', CustomerRole::NAME])
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
