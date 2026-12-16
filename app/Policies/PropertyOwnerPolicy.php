<?php

namespace App\Policies;

use App\Models\PropertyOwner;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class PropertyOwnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageOwners($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageOwners($user);
    }

    public function update(User $user, PropertyOwner $owner): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Admin');
    }

    public function delete(User $user, PropertyOwner $owner): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Admin');
    }

    private function canManageOwners(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Admin')
            || AdminDashboardAccess::hasActiveRole($user, 'Agent');
    }
}
