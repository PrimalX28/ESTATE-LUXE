<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AdminDashboardAccess
{
    public const SYSTEM_ADMIN_PERMISSION = 'manage system permissions';

    /**
     * The generic dashboard only dispatches users to their assigned active role.
     */
    public static function allows(User $user): bool
    {
        $request = request();
        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            if ($request->attributes->has('activeRole')) {
                return false;
            }

            $activeRole = self::activeRole($user);
        }

        if (! $activeRole instanceof Role) {
            return false;
        }

        $availableRoles = $request->attributes->get('availableRoles');
        if (! $availableRoles instanceof Collection) {
            $availableRoles = self::assignedRoles($user);
        }

        $assignedRole = $availableRoles->firstWhere('id', $activeRole->getKey());

        if (! $assignedRole instanceof Role || $assignedRole->guard_name !== 'web') {
            return false;
        }

        return $activeRole->name === 'Admin';
    }

    public static function isAdminDashboardRole(?Role $role): bool
    {
        return Str::lower($role?->name ?? '') === 'admin';
    }

    /**
     * A stable system capability, not a role-name check and not a list of
     * every module permission currently registered in the database.
     */
    public static function isSuperAdmin(User $user): bool
    {
        return $user->permissions()
            ->where('guard_name', 'web')
            ->where('name', self::SYSTEM_ADMIN_PERMISSION)
            ->exists()
            || $user->roles()
                ->where('guard_name', 'web')
                ->whereHas('permissions', fn ($query) => $query
                    ->where('permissions.guard_name', 'web')
                    ->where('permissions.name', self::SYSTEM_ADMIN_PERMISSION))
                ->exists();
    }

    public static function lockSystemAdminCapability(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->where('name', self::SYSTEM_ADMIN_PERMISSION)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Lock order for account-role coordination: system capability, Admin role,
     * then the affected user or role row.
     */
    public static function lockAdminMembershipCoordination(): void
    {
        self::lockSystemAdminCapability();

        Role::query()
            ->where('guard_name', 'web')
            ->where('name', 'Admin')
            ->orderBy('id')
            ->lockForUpdate()
            ->first();
    }

    public static function activeAdminCount(
        ?int $excludingUserId = null,
        ?int $excludingRoleId = null
    ): int {
        return User::query()
            ->where('is_active', true)
            ->when($excludingUserId !== null, fn ($query) => $query
                ->where('users.id', '!=', $excludingUserId))
            ->whereHas('roles', function ($roles) use ($excludingRoleId): void {
                $roles->where('roles.guard_name', 'web')
                    ->where('roles.name', 'Admin')
                    ->when($excludingRoleId !== null, fn ($query) => $query
                        ->where('roles.id', '!=', $excludingRoleId));
            })
            ->distinct('users.id')
            ->count('users.id');
    }

    public static function assertActiveSystemAdministratorExists(string $field = 'permissions'): void
    {
        $exists = User::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereHas('roles.permissions', fn ($permissions) => $permissions
                    ->where('permissions.guard_name', 'web')
                    ->where('permissions.name', self::SYSTEM_ADMIN_PERMISSION))
                    ->orWhereHas('permissions', fn ($permissions) => $permissions
                        ->where('permissions.guard_name', 'web')
                        ->where('permissions.name', self::SYSTEM_ADMIN_PERMISSION));
            })
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                $field => 'At least one active user must retain the manage system permissions capability.',
            ]);
        }
    }

    /**
     * Resolve grantable permissions through the active-role Gate rules.
     *
     * @return array<int, int|string>
     */
    public static function permissionIdsUserCanGrant(User $user): array
    {
        $request = request();
        $activeRole = $request->attributes->get('activeRole');
        $activeRoleId = $activeRole instanceof Role ? $activeRole->getKey() : 'none';
        $cacheKey = 'admin-dashboard.grantable-permissions.'.$user->getKey().'.'.$activeRoleId;
        $cachedPermissionIds = $request->attributes->get($cacheKey);

        if (is_array($cachedPermissionIds)) {
            return $cachedPermissionIds;
        }

        $permissionIds = Permission::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name'])
            ->filter(fn (Permission $permission): bool => $user->can($permission->name))
            ->modelKeys();

        $request->attributes->set($cacheKey, $permissionIds);

        return $permissionIds;
    }

    /**
     * @return Collection<int, Role>
     */
    public static function assignedRoles(User $user): EloquentCollection
    {
        return $user->roles()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['roles.id', 'roles.name', 'roles.guard_name']);
    }

    public static function activeRole(User $user, ?int $preferredRoleId = null): ?Role
    {
        $roles = self::assignedRoles($user);
        $sessionHasRole = session()->has('active_role_id');
        $roleId = $preferredRoleId ?? session('active_role_id');
        $hasSelectedRole = $preferredRoleId !== null || $sessionHasRole;
        $role = $hasSelectedRole
            ? $roles->firstWhere('id', $roleId)
            : $roles->first();

        if ($role) {
            session(['active_role_id' => $role->id]);
        } elseif (! $sessionHasRole || $roles->isEmpty()) {
            session()->forget('active_role_id');
        }

        return $role;
    }

    public static function hasActiveRole(User $user, string $roleName): bool
    {
        $request = request();

        if ($request->is('api/*')) {
            return false;
        }

        $availableRoles = $request->attributes->get('availableRoles');
        if (! $availableRoles instanceof Collection) {
            $availableRoles = self::assignedRoles($user);
        }

        $activeRole = $request->attributes->get('activeRole');
        if (! $activeRole instanceof Role) {
            if ($request->attributes->has('activeRole')) {
                return false;
            }

            $activeRole = session()->has('active_role_id')
                ? $availableRoles->firstWhere('id', session('active_role_id'))
                : $availableRoles->first();
        }

        if (! $activeRole instanceof Role || $activeRole->guard_name !== 'web') {
            return false;
        }

        $assignedRole = $availableRoles->firstWhere('id', $activeRole->getKey());

        return $assignedRole instanceof Role
            && $assignedRole->guard_name === 'web'
            && $assignedRole->name === $roleName;
    }

    public static function dashboardUrlFor(User $user): string
    {
        $role = self::activeRole($user);

        return $role
            ? route('role.dashboard', ['roleSlug' => self::slugFor($role)])
            : route('home');
    }

    /**
     * Resolve the destination after a successful web login.
     *
     * Customers land on the public homepage; every other role keeps the
     * existing role-dashboard behavior.
     */
    public static function postLoginUrlFor(User $user): string
    {
        $role = self::activeRole($user);

        if (! $role) {
            return session()->has('active_role_id')
                ? route('active-role.recovery')
                : route('home');
        }

        if ($role->name === CustomerRole::NAME) {
            return route('home');
        }

        return self::dashboardUrlFor($user);
    }

    public static function profileUrlFor(User $user): string
    {
        $role = self::activeRole($user);

        return $role
            ? route('role.profile', ['roleSlug' => self::slugFor($role)])
            : route('profile.edit');
    }

    public static function slugFor(Role $role): string
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);

        return self::slugsForRoles($roles, $roles)[$role->getKey()]
            ?? self::baseSlug($role);
    }

    /**
     * @param Collection<int, Role> $roles
     * @param Collection<int, Role>|null $allRoles
     * @return array<int, string>
     */
    public static function slugsForRoles(Collection $roles, ?Collection $allRoles = null): array
    {
        $allRoles ??= Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);
        $applicationRoles = $allRoles->reject(
            fn (Role $candidate): bool => Str::lower($candidate->name) === 'super-admin'
        );
        $counts = $applicationRoles->countBy(fn (Role $candidate): string => self::baseSlug($candidate));

        return $roles->mapWithKeys(function (Role $role) use ($counts): array {
            $base = self::baseSlug($role);

            if (Str::lower($role->name) === 'super-admin') {
                return [$role->getKey() => 'admin'];
            }

            return [$role->getKey() => $counts->get($base) > 1 ? "{$base}--{$role->getKey()}" : $base];
        })->all();
    }

    /**
     * @return array{role: Role|null, allRoles: Collection<int, Role>}
     */
    public static function resolveSlug(string $slug): array
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);
        $slugs = self::slugsForRoles($roles, $roles);
        if (Str::lower($slug) === 'admin') {
            $adminRole = $roles->first(
                fn (Role $candidate): bool => Str::lower($candidate->name) === 'admin'
            );

            return [
                'role' => $adminRole,
                'allRoles' => $roles,
            ];
        }

        $role = $roles->first(fn (Role $candidate): bool => ($slugs[$candidate->getKey()] ?? null) === $slug);

        return ['role' => $role, 'allRoles' => $roles];
    }

    private static function baseSlug(Role $role): string
    {
        return Str::slug($role->name) ?: 'role';
    }
}
