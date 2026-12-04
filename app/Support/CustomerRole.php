<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;

final class CustomerRole
{
    public const NAME = 'Customer';

    public static function ensureExists(): Role
    {
        return Role::query()->firstOrCreate([
            'name' => self::NAME,
            'guard_name' => 'web',
        ]);
    }

    public static function assignTo(User $user): void
    {
        $role = self::ensureExists();

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }
}
