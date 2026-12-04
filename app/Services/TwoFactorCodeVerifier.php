<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class TwoFactorCodeVerifier
{
    public function verify(User $user, string $code): bool
    {
        $google2fa = app('pragmarx.google2fa');

        $isValid = preg_match('/^\d{6}$/', $code) === 1
            ? $google2fa->verifyKey($user->google2fa_secret, $code)
            : false;

        if (! $isValid && is_array($user->two_factor_recovery_codes)) {
            $remainingCodes = $user->two_factor_recovery_codes;

            foreach ($remainingCodes as $index => $hashedCode) {
                if (! Hash::check(strtoupper($code), $hashedCode)) {
                    continue;
                }

                unset($remainingCodes[$index]);
                $user->two_factor_recovery_codes = array_values($remainingCodes);
                $user->save();

                return true;
            }
        }

        return $isValid;
    }
}
