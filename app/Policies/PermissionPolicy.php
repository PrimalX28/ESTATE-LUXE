<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage permissions');
    }

    public function view(User $user, Permission $permission): bool
    {
        return $permission->guard_name === 'web'
            && $user->can('manage permissions');
    }

    public function create(User $user): bool
    {
        return $user->can('manage permissions');
    }

    public function update(User $user, Permission $permission): bool
    {
        return $permission->guard_name === 'web'
            && $user->can('manage permissions')
            && ($permission->name !== 'manage system permissions'
                || $user->can('manage system permissions'));
    }

    public function delete(User $user, Permission $permission): bool
    {
        return $this->update($user, $permission);
    }
}
