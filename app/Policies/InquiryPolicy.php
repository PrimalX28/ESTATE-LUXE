<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;

class InquiryPolicy
{
    protected function isAdmin(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Admin');
    }

    protected function isAgent(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Agent');
    }

    protected function isCustomer(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME);
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user)
            || $this->isAgent($user)
            || $this->isCustomer($user);
    }

    public function create(User $user): bool
    {
        return $this->isCustomer($user);
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $this->isAdmin($user)
            || $this->isAssignedAgent($user, $inquiry)
            || $this->isOwner($user, $inquiry);
    }

    public function assign(User $user, Inquiry $inquiry): bool
    {
        return $this->isAdmin($user);
    }

    public function updateStatus(User $user, Inquiry $inquiry): bool
    {
        return $this->isAdmin($user)
            || ($this->isAgent($user) && $this->isAssignedAgent($user, $inquiry));
    }

    public function confirmAgreementAsCustomer(User $user, Inquiry $inquiry): bool
    {
        return $this->isOwner($user, $inquiry);
    }

    public function confirmAgreementAsAgent(User $user, Inquiry $inquiry): bool
    {
        return $this->isAssignedAgent($user, $inquiry);
    }

    public function sendMessage(User $user, Inquiry $inquiry): bool
    {
        return $this->isAdmin($user)
            || $this->isOwner($user, $inquiry);
    }

    public function replyToCustomer(User $user, Inquiry $inquiry): bool
    {
        return $this->isAssignedAgent($user, $inquiry);
    }

    protected function isAssignedAgent(User $user, Inquiry $inquiry): bool
    {
        return $this->isAgent($user)
            && $inquiry->assignments()
                ->where('agent_id', $user->id)
                ->whereNull('unassigned_at')
                ->exists();
    }

    protected function isOwner(User $user, Inquiry $inquiry): bool
    {
        return $this->isCustomer($user)
            && (int) $inquiry->customer_id === (int) $user->getKey();
    }
}
