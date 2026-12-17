<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;

class AppointmentPolicy
{
    private function canManageAsAdmin(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Admin')
            && $user->can('manage appointments');
    }

    public function viewAny(User $user): bool
    {
        return $this->canManageAsAdmin($user);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->canManageAsAdmin($user);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->canManageAsAdmin($user);
    }

    public function updateSchedule(User $user, Appointment $appointment): bool
    {
        return $this->canManageAsAdmin($user)
            && in_array($appointment->status, Appointment::SCHEDULE_EDITABLE_STATUSES, true);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $this->canManageAsAdmin($user);
    }

    public function viewAsAgent(User $user, Appointment $appointment): bool
    {
        if (! AdminDashboardAccess::hasActiveRole($user, 'Agent')) {
            return false;
        }

        return $appointment->assignedAgentId() === (int) $user->getKey();
    }

    public function updateStatusAsAgent(User $user, Appointment $appointment): bool
    {
        if (! AdminDashboardAccess::hasActiveRole($user, 'Agent')) {
            return false;
        }

        return $appointment->assignedAgentId() === (int) $user->getKey();
    }

    public function cancelAsAgent(User $user, Appointment $appointment): bool
    {
        return $this->updateStatusAsAgent($user, $appointment);
    }

    public function viewAnyAsCustomer(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME);
    }

    public function viewAsCustomer(User $user, Appointment $appointment): bool
    {
        if (! AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME)) {
            return false;
        }

        if ((int) $appointment->customer_id === (int) $user->getKey()) {
            return true;
        }

        if ($appointment->inquiry_id === null) {
            return false;
        }

        return $appointment->inquiry()
            ->where('customer_id', $user->getKey())
            ->exists();
    }
}
