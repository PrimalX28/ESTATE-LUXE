<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;

class PropertyPolicy
{
    protected function isAdmin(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Admin');
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user)
            || AdminDashboardAccess::hasActiveRole($user, 'Agent');
    }

    /**
     * Read-only access to the customer catalog (approved properties with an
     * available listing). This ability never grants management access.
     */
    public function browseAvailable(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME);
    }

    public function view(User $user, Property $property): bool
    {
        return $this->isAdmin($user)
            || $this->isAssignedAgent($user, $property);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user)
            || AdminDashboardAccess::hasActiveRole($user, 'Agent');
    }

    public function update(User $user, Property $property): bool
    {
        return $this->isAdmin($user)
            || $this->isAssignedAgent($user, $property);
    }


    public function approve(User $user, Property $property): bool
    {
        return $this->isAdmin($user);
    }

    protected function isAssignedAgent(User $user, Property $property): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Agent')
            && $property->assignments()
                ->where('agent_id', $user->id)
                ->whereNull('unassigned_at')
                ->exists();
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->isAdmin($user);
    }

}