<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountDeactivationService
{
    public function __construct(
        private users $userService,
        private PropertyService $propertyService
    ) {}

    public function deactivateSelf(
        User $authenticatedUser,
        string $currentPassword,
        ?string $reason = null
    ): User {
        $currentActor = Auth::guard('web')->user();

        if (
            ! $currentActor instanceof User
            || ! $currentActor->is($authenticatedUser)
        ) {
            throw ValidationException::withMessages([
                'account' => 'Only the authenticated account owner may deactivate this account.',
            ]);
        }

        if (! (bool) $authenticatedUser->is_active) {
            throw ValidationException::withMessages([
                'account' => 'This account is already inactive.',
            ]);
        }

        if (! Hash::check($currentPassword, $authenticatedUser->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The provided password does not match your current password.',
            ]);
        }

        return $this->userService->deactivateSelf(
            $authenticatedUser,
            $reason,
            function (User $lockedUser): void {
                if (! $lockedUser->hasRole('Agent', 'web')) {
                    return;
                }

                $this->propertyService->unassignAllActiveAssignmentsForAgent(
                    $lockedUser,
                    $lockedUser
                );
            }
        );
    }
}
