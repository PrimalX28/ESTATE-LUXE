<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use App\Support\CustomerRole;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Admin');
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->hasRole('Admin');
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->hasRole('Admin');
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->hasRole('Admin');
    }

    public function viewAsAgent(User $user, Appointment $appointment): bool
    {
        if (! $user->hasRole('Agent')) {
            return false;
        }

        return $appointment->activeAssignment()
            ->where('agent_id', $user->getKey())
            ->whereNull('unassigned_at')
            ->exists();
    }

    public function updateStatusAsAgent(User $user, Appointment $appointment): bool
    {
        if (! $user->hasRole('Agent')) {
            return false;
        }

        return $appointment->activeAssignment()
            ->where('agent_id', $user->getKey())
            ->whereNull('unassigned_at')
            ->exists();
    }

    public function viewAnyAsCustomer(User $user): bool
    {
        return $user->hasRole(CustomerRole::NAME);
    }

    public function viewAsCustomer(User $user, Appointment $appointment): bool
    {
        if (! $user->hasRole(CustomerRole::NAME)) {
            return false;
        }

        return $appointment->inquiry()
            ->where('customer_id', $user->getKey())
            ->exists();
    }
}
