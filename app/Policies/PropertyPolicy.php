<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    protected function isAdmin(User $user): bool
    {
        return $user->hasRole('super-admin');
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $user->hasRole('Agent');
    }

    public function view(User $user, Property $property): bool
    {
        return $this->isAdmin($user)
            || $property->created_by === $user->id
            || $this->isAssignedAgent($user, $property);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $user->hasRole('Agent');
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
        return $user->hasRole('Agent')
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