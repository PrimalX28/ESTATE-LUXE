<?php

namespace App\Support;

use App\Models\User;

final class AdminContractAccess
{
    public const PERMISSION = 'manage contracts';

    public static function allows(mixed $user): bool
    {
        return $user instanceof User
            && (bool) $user->is_active
            && AdminDashboardAccess::hasActiveRole($user, 'Admin')
            && $user->can(self::PERMISSION);
    }

    public static function authorize(mixed $user): void
    {
        abort_unless(self::allows($user), 403);
    }
}
