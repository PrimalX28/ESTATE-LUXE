<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\UserStatusHistory;
use App\Repositories\UserRepository;
use App\Services\AuditLogService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Passport;
use Closure;

class users extends common
{
    protected UserRepository $userRepository;
    private readonly AuditLogService $auditLogService;

    public function __construct(
        UserRepository $userRepository,
        AuditLogService $auditLogService
    )
    {
        parent::__construct($userRepository);
        $this->userRepository = $userRepository;
        $this->auditLogService = $auditLogService;
    }

    // Role-specific logic, not CRUD

    public function assignRoleToUser($userId, $roleId)
    {
        return DB::transaction(function () use ($userId, $roleId): ?User {
            AdminDashboardAccess::lockAdminMembershipCoordination();
            $user = User::query()->lockForUpdate()->find($userId);
            $role = Role::find($roleId);

            if ($user && $role) {
                $user->assignRole($role);
            }

            return $user;
        });
    }

    public function getByEmail($email)
    {
        return $this->userRepository->getByEmail($email);
    }

    public function paginateForAdministration(
        array $filters,
        bool $includeDetails = false
    ): LengthAwarePaginator {
        $columns = [
            'id',
            'name',
            'email',
            'email_verified_at',
            'is_active',
            'created_at',
        ];

        if ($includeDetails) {
            $columns = [
                ...$columns,
                'phone',
                'account_source',
                'created_by',
            ];
        }

        $query = $this->userRepository->query()
            ->select($columns)
            ->with([
                'roles' => function ($roles) use ($includeDetails): void {
                    if ($includeDetails) {
                        $roles->where('roles.guard_name', 'web');
                    }

                    $roles->select(['roles.id', 'roles.name', 'roles.guard_name'])
                        ->with([
                            'permissions' => fn ($permissions) => $permissions
                                ->select(
                                    $includeDetails
                                        ? ['permissions.id', 'permissions.name', 'permissions.guard_name']
                                        : ['permissions.id']
                                ),
                        ]);
                },
                'permissions' => function ($permissions) use ($includeDetails): void {
                    if ($includeDetails) {
                        $permissions->where('permissions.guard_name', 'web');
                    }

                    $permissions->select(
                        $includeDetails
                            ? ['permissions.id', 'permissions.name', 'permissions.guard_name']
                            : ['permissions.id']
                    );
                },
            ])
            ->withCount('roles');

        if ($includeDetails) {
            $query->withCount([
                'propertyAssignments as assigned_properties_count' => static fn (Builder $assignments) => $assignments
                    ->whereNull('unassigned_at'),
            ]);
            $query->with([
                'createdBy:id,name',
                'statusHistory.changedBy:id,name',
                'media',
            ]);
        }

        if (! empty($filters['search'])) {
            $term = trim($filters['search']);

            $query->where(function (Builder $query) use ($term, $includeDetails): void {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");

                if ($includeDetails) {
                    $query->orWhere('phone', 'like', "%{$term}%");
                }

                $query->orWhereHas('roles', function (Builder $roles) use (
                    $term,
                    $includeDetails
                ): void {
                    if ($includeDetails) {
                        $roles->where('roles.guard_name', 'web');
                    }

                    $roles->where('roles.name', 'like', "%{$term}%");
                });
            });
        }

        if (! empty($filters['role'])) {
            $query->whereHas('roles', fn (Builder $query) => $query
                ->where('roles.id', $filters['role']));
        }

        if (($filters['verified'] ?? null) === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif (($filters['verified'] ?? null) === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('is_active', true);
        } elseif (($filters['status'] ?? null) === 'inactive') {
            $query->where('is_active', false);
        }

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        if ($sort === 'name') {
            $query->orderBy('name', $direction);
        } elseif (in_array($sort, [
            'email',
            'email_verified_at',
            'created_at',
            'roles_count',
        ], true)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->latest();
        }

        $perPage = (int) ($filters['per_page'] ?? 15);
        if (! in_array($perPage, [8, 10, 15], true)) {
            $perPage = 15;
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{total: int, administrators: int, agents: int, customers: int, active: int, inactive: int}
     */
    public function administrationSummaryCounts(): array
    {
        $countUsersWithRole = static function (?string $roleName): int {
            if ($roleName === null) {
                return 0;
            }

            return User::query()
                ->whereHas('roles', fn (Builder $roles) => $roles
                    ->where('roles.guard_name', 'web')
                    ->where('roles.name', $roleName))
                ->distinct('users.id')
                ->count('users.id');
        };

        $administrators = User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles
                ->where('roles.guard_name', 'web')
                ->whereHas('permissions', fn (Builder $permissions) => $permissions
                    ->where('permissions.guard_name', 'web')
                    ->where('permissions.name', AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION)))
            ->distinct('users.id')
            ->count('users.id');

        return [
            'total' => User::query()->count(),
            'administrators' => $administrators,
            'agents' => $countUsersWithRole(
                Role::query()
                    ->where('guard_name', 'web')
                    ->where('name', 'Agent')
                    ->value('name')
            ),
            'customers' => $countUsersWithRole(
                Role::query()
                    ->where('guard_name', 'web')
                    ->where('name', CustomerRole::NAME)
                    ->value('name')
            ),
            'active' => User::query()->where('is_active', true)->count(),
            'inactive' => User::query()->where('is_active', false)->count(),
        ];
    }

    public function loadForAdministration(User $user): User
    {
        return $user->load([
            'roles.permissions',
            'permissions',
            'createdBy',
            'statusHistory.changedBy',
        ]);
    }

    public function createForAdministration(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            AdminDashboardAccess::lockAdminMembershipCoordination();
            $roles = $data['roles'] ?? [];

            unset($data['roles'], $data['roles_present']);

            $data['account_source'] = 'admin';

            $user = $this->userRepository->create($data);

            $roleModels = Role::query()
                ->where('guard_name', 'web')
                ->whereIn('id', $roles)
                ->get();

            $user->syncRoles($roleModels);
            $user->load('roles');

            $this->auditLogService->record(
                action: 'user.created',
                auditable: $user,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'account_source' => $user->account_source,
                    'roles' => $roleModels->pluck('name')->sort()->values()->all(),
                ]
            );

            return $user;
        });
    }

    public function updateForAdministration(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            AdminDashboardAccess::lockAdminMembershipCoordination();
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            $oldProfile = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ];
            $oldRoleNames = $user->roles()
                ->where('roles.guard_name', 'web')
                ->pluck('roles.name')
                ->sort()
                ->values()
                ->all();

            $roles = $data['roles'] ?? [];

            unset($data['roles'], $data['roles_present']);

            $passwordWasProvided = filled($data['password'] ?? null);

            if (! $passwordWasProvided) {
                unset($data['password']);
            }

            $roleModels = Role::query()
                ->where('guard_name', 'web')
                ->whereIn('id', $roles)
                ->with('permissions')
                ->get();

            $hasDirectSystemPermission = $user->permissions()
                ->where('name', 'manage system permissions')
                ->where('guard_name', 'web')
                ->exists();

            $hasRoleSystemPermission = $roleModels->contains(
                fn (Role $role) => $role->permissions->contains(
                    fn ($permission) => $permission->name === 'manage system permissions'
                        && $permission->guard_name === 'web'
                )
            );

            $willRemainSuperAdmin = $hasDirectSystemPermission
                || $hasRoleSystemPermission;
            $willRemainAdmin = $roleModels->contains(
                fn (Role $role): bool => $role->guard_name === 'web'
                    && $role->name === 'Admin'
            );

            if (
                $user->is_active
                && $user->hasRole('Admin', 'web')
                && ! $willRemainAdmin
                && AdminDashboardAccess::activeAdminCount(
                    excludingUserId: (int) $user->getKey()
                ) === 0
            ) {
                throw ValidationException::withMessages([
                    'roles' => 'The last active Admin cannot lose Admin role membership.',
                ]);
            }

            if (
                $user->is_active
                && AdminDashboardAccess::isSuperAdmin($user)
                && ! $willRemainSuperAdmin
            ) {
                $anotherActiveSuperAdmin = User::query()
                    ->where('is_active', true)
                    ->where('id', '!=', $user->getKey())
                    ->where(function (Builder $query): void {
                        $query->whereHas(
                            'roles.permissions',
                            fn (Builder $permissions) => $permissions
                                ->where('permissions.name', 'manage system permissions')
                                ->where('permissions.guard_name', 'web')
                        )->orWhereHas(
                            'permissions',
                            fn (Builder $permissions) => $permissions
                                ->where('permissions.name', 'manage system permissions')
                                ->where('permissions.guard_name', 'web')
                        );
                    })
                    ->orderBy('users.id')
                    ->lockForUpdate()
                    ->first(['users.id']);

                if (! $anotherActiveSuperAdmin) {
                    throw ValidationException::withMessages([
                        'roles' => 'The last active Super Admin cannot lose system permission access.',
                    ]);
                }
            }

            $user->update($data);
            $user->syncRoles($roleModels);

            $user = $user->refresh()->load('roles');
            $newProfile = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ];
            $newRoleNames = $user->roles
                ->pluck('name')
                ->sort()
                ->values()
                ->all();

            if ($oldProfile !== $newProfile) {
                $this->auditLogService->record(
                    action: 'user.updated',
                    auditable: $user,
                    oldValues: $oldProfile,
                    newValues: $newProfile
                );
            }

            if ($oldRoleNames !== $newRoleNames) {
                $this->auditLogService->record(
                    action: 'user.roles_changed',
                    auditable: $user,
                    oldValues: ['roles' => $oldRoleNames],
                    newValues: ['roles' => $newRoleNames]
                );
            }

            if ($passwordWasProvided) {
                $this->auditLogService->record(
                    action: 'user.password_changed',
                    auditable: $user,
                    newValues: ['password_changed' => true]
                );
            }

            return $user;
        });
    }

    public function promoteCustomerToAgent(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor): User {
            AdminDashboardAccess::lockAdminMembershipCoordination();
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            $customerRole = Role::query()
                ->where('guard_name', 'web')
                ->where('name', CustomerRole::NAME)
                ->first();
            $agentRole = Role::query()
                ->where('guard_name', 'web')
                ->where('name', 'Agent')
                ->with('permissions')
                ->first();

            if ($customerRole === null || ! $user->hasRole($customerRole)) {
                throw ValidationException::withMessages([
                    'user' => 'Only customers can be assigned as Agents.',
                ]);
            }

            if ($agentRole === null) {
                throw ValidationException::withMessages([
                    'role' => 'The Agent role is unavailable.',
                ]);
            }

            if ($user->hasRole($agentRole)) {
                throw ValidationException::withMessages([
                    'user' => 'This user is already assigned as an Agent.',
                ]);
            }

            $unmanageablePermissions = array_diff(
                $agentRole->permissions->modelKeys(),
                AdminDashboardAccess::permissionIdsUserCanGrant($actor)
            );

            if ($unmanageablePermissions !== []) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot assign the Agent role with your current permissions.',
                ]);
            }

            $oldRoleNames = $user->roles()
                ->where('roles.guard_name', 'web')
                ->pluck('roles.name')
                ->sort()
                ->values()
                ->all();

            $roles = $user->roles()
                ->where('roles.guard_name', 'web')
                ->get()
                ->reject(fn (Role $role): bool => $role->is($customerRole))
                ->push($agentRole);

            $user->syncRoles($roles);
            $user = $user->refresh()->load('roles');
            $newRoleNames = $user->roles
                ->pluck('name')
                ->sort()
                ->values()
                ->all();

            if ($oldRoleNames !== $newRoleNames) {
                $this->auditLogService->record(
                    action: 'user.promoted_to_agent',
                    auditable: $user,
                    actor: $actor,
                    oldValues: ['roles' => $oldRoleNames],
                    newValues: ['roles' => $newRoleNames]
                );
            }

            return $user;
        });
    }

    public function changeStatusForAdministration(
        User $user,
        User $actor,
        bool $isActive,
        ?string $reason = null
    ): User {
        return $this->changeStatusWithinTransaction(
            $user,
            $actor,
            $isActive,
            $reason,
            'admin',
            false
        );
    }

    public function deactivateSelf(
        User $authenticatedUser,
        ?string $reason = null,
        ?Closure $beforeDeactivation = null
    ): User {
        return $this->changeStatusWithinTransaction(
            $authenticatedUser,
            $authenticatedUser,
            false,
            $reason,
            'self-service',
            true,
            $beforeDeactivation
        );
    }

    private function changeStatusWithinTransaction(
        User $user,
        User $actor,
        bool $isActive,
        ?string $reason,
        string $changeSource,
        bool $isSelfDeactivation,
        ?Closure $beforeDeactivation = null
    ): User {
        return DB::transaction(function () use (
            $user,
            $actor,
            $isActive,
            $reason,
            $changeSource,
            $isSelfDeactivation,
            $beforeDeactivation
        ): User {
            AdminDashboardAccess::lockAdminMembershipCoordination();
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            $oldStatus = (bool) $user->is_active;

            if ($oldStatus === $isActive) {
                return $user;
            }

            if (! $isActive && $isSelfDeactivation && $beforeDeactivation !== null) {
                $beforeDeactivation($user);
            }

            if (
                ! $isActive
                && AdminDashboardAccess::isSuperAdmin($user)
            ) {
                $activeSuperAdmins = User::query()
                    ->where('is_active', true)
                    ->where(function (Builder $query): void {
                        $query->whereHas(
                            'roles.permissions',
                            fn (Builder $permissions) => $permissions
                                ->where('permissions.name', 'manage system permissions')
                                ->where('permissions.guard_name', 'web')
                        )->orWhereHas(
                            'permissions',
                            fn (Builder $permissions) => $permissions
                                ->where('permissions.name', 'manage system permissions')
                                ->where('permissions.guard_name', 'web')
                        );
                    })
                    ->count();

                if ($activeSuperAdmins <= 1) {
                    throw ValidationException::withMessages([
                        'status' => 'The last active Super Admin cannot be deactivated.',
                    ]);
                }
            }

            if (
                $isSelfDeactivation
                && ! $isActive
                && $user->hasRole('Admin', 'web')
            ) {
                $activeAdminCount = AdminDashboardAccess::activeAdminCount();
                if ($activeAdminCount <= 1) {
                    throw ValidationException::withMessages([
                        'status' => 'The last active Admin cannot be deactivated.',
                    ]);
                }
            }

            $user->is_active = $isActive;
            $user->save();

            if (! $isActive) {
                $tokens = $user->tokens();
                $tokenIds = (clone $tokens)->select('id');
                $refreshTokenModel = Passport::refreshToken();

                $refreshTokenModel->newQuery()
                    ->whereIn('access_token_id', $tokenIds)
                    ->where('revoked', false)
                    ->update(['revoked' => true]);

                $tokens
                    ->where('revoked', false)
                    ->update(['revoked' => true]);
            }

            UserStatusHistory::query()->create([
                'user_id' => $user->getKey(),
                'changed_by' => $actor->getKey(),
                'old_status' => $oldStatus,
                'new_status' => $isActive,
                'change_source' => $changeSource,
                'reason' => $reason,
            ]);

            $this->auditLogService->record(
                action: 'user.status_changed',
                auditable: $user,
                actor: $actor,
                oldValues: [
                    'is_active' => $oldStatus,
                    'change_source' => null,
                    'reason' => null,
                ],
                newValues: [
                    'is_active' => $isActive,
                    'change_source' => $changeSource,
                    'reason' => $reason,
                ]
            );

            return $user->refresh();
        });
    }
}
