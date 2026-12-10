<?php

namespace App\Policies;

use App\Models\AgencySetting;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class AgencySettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user);
    }

    public function view(User $user, AgencySetting $setting): bool
    {
        return $this->allows($user);
    }

    public function update(User $user, AgencySetting $setting): bool
    {
        return $this->allows($user);
    }

    public function delete(User $user, AgencySetting $setting): bool
    {
        return false;
    }

    private function allows(User $user): bool
    {
        $activeRole = request()->attributes->get('activeRole')
            ?? AdminDashboardAccess::activeRole($user);

        return $activeRole?->name === 'Admin'
            && $user->can('manage settings');
    }
}
