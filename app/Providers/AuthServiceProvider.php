<?php

namespace App\Providers;

use App\Models\ClientProfile;
use App\Models\AgencySetting;
use App\Models\CommonTable;
use App\Models\Appointment;
use App\Models\Inquiry;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Organization;
use App\Models\PropertyOwner;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\ClientProfilePolicy;
use App\Policies\AgencySettingPolicy;
use App\Policies\CommonTablePolicy;
use App\Policies\AppointmentPolicy;
use App\Policies\InquiryPolicy;
use App\Policies\MasterDataCategoryPolicy;
use App\Policies\MasterDataItemPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PropertyOwnerPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Appointment::class => AppointmentPolicy::class,
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        Permission::class => PermissionPolicy::class,
        Organization::class => OrganizationPolicy::class,
        PropertyOwner::class => PropertyOwnerPolicy::class,
        ClientProfile::class => ClientProfilePolicy::class,
        Inquiry::class => InquiryPolicy::class,
        CommonTable::class => CommonTablePolicy::class,
        MasterDataCategory::class => MasterDataCategoryPolicy::class,
        MasterDataItem::class => MasterDataItemPolicy::class,
        AgencySetting::class => AgencySettingPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        Gate::before(function (User $user, string $ability): ?bool {
            $request = request();
            $cacheKey = 'authorization.web-permission-exists.'.$ability;
            $isWebPermission = $request->attributes->get($cacheKey);

            if ($isWebPermission === null) {
                $isWebPermission = Permission::query()
                    ->where('guard_name', 'web')
                    ->where('name', $ability)
                    ->exists();
                $request->attributes->set($cacheKey, $isWebPermission);
            }

            if (! $isWebPermission) {
                return null;
            }

            if ($request->is('api/*')) {
                $adminRole = AdminDashboardAccess::assignedRoles($user)
                    ->firstWhere('name', 'Admin');

                if (! $adminRole instanceof Role) {
                    return false;
                }

                return $adminRole->hasPermissionTo($ability, 'web')
                    || $user->hasDirectPermission($ability);
            }

            if (! $request->route()) {
                return $user->checkPermissionTo($ability, 'web') ?: null;
            }

            $activeRole = $request->attributes->get('activeRole');

            if (! $activeRole instanceof Role) {
                if ($request->routeIs('role.*') || $request->attributes->has('activeRole')) {
                    return false;
                }

                $activeRole = AdminDashboardAccess::activeRole($user);
            }

            if (! $activeRole instanceof Role) {
                return false;
            }

            $availableRoles = $request->attributes->get('availableRoles');
            if (! $availableRoles instanceof \Illuminate\Support\Collection) {
                $availableRoles = AdminDashboardAccess::assignedRoles($user);
            }

            $assignedActiveRole = $availableRoles->firstWhere('id', $activeRole->getKey());

            if (! $assignedActiveRole instanceof Role || $assignedActiveRole->guard_name !== 'web') {
                return false;
            }

            return $assignedActiveRole->hasPermissionTo($ability, 'web')
                || (
                    $assignedActiveRole->name === 'Admin'
                    && $user->hasDirectPermission($ability)
                );
        });

        Gate::define('access-admin-dashboard', [AdminDashboardAccess::class, 'allows']);
    }
}
