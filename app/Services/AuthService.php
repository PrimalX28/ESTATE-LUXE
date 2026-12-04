<?php

namespace App\Services;

use App\Contracts\UserInterface;
use App\Http\Resources\AuthResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AuthService
{
    private const API_TWO_FACTOR_TTL_MINUTES = 5;

    private const API_TWO_FACTOR_MAX_ATTEMPTS = 5;

    public function __construct(protected UserInterface $users) {}

    /**
     * API Login for frontend UI
     */
    public function apiLogin(array $credentials, Request $request)
    {
        // 🔐 Optional reCAPTCHA
        $recaptchaToken = $credentials['recaptcha_token'] ?? null;

        if ($recaptchaToken) {
            $recaptcha = Http::asForm()->post(
                'https://www.google.com/recaptcha/api/siteverify',
                [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $recaptchaToken,
                ]
            )->json();

            if (! ($recaptcha['success'] ?? false) || ($recaptcha['score'] ?? 0) < 0.5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Security verification failed',
                ], 422);
            }
        }

        // 🔑 Validate credentials
        $user = $this->users->getByEmail($credentials['email']);

        if (
            ! $user
            || ! $user->is_active
            || ! Hash::check($credentials['password'], $user->password)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        // 🔒 Optional 2FA
        if ($user->two_factor_enabled) {
            $challengeId = $this->createApiTwoFactorChallenge($user);

            return response()->json([
                'success' => false,
                'two_factor' => true,
                'message' => '2FA required',
                'challenge_id' => $challengeId,
            ]);
        }

        return $this->createApiAuthResource($user);
    }

    public function verifyApiTwoFactorChallenge(string $challengeId, string $code): AuthResource|JsonResponse
    {
        $challengeHash = hash('sha256', $challengeId);
        $challengeKey = "api:two-factor:challenge:{$challengeHash}";
        $lock = Cache::lock("{$challengeKey}:lock", 300);

        if (! $lock->get()) {
            return response()->json([
                'success' => false,
                'message' => 'Too many verification attempts. Please try again.',
            ], 429);
        }

        try {
            $challenge = Cache::get($challengeKey);

            if (
                ! is_array($challenge)
                || ! isset($challenge['user_id'], $challenge['attempts'], $challenge['expires_at'])
                || ! is_numeric($challenge['user_id'])
                || ! is_numeric($challenge['attempts'])
                || ! is_numeric($challenge['expires_at'])
                || (int) $challenge['expires_at'] <= now()->timestamp
            ) {
                return $this->invalidApiTwoFactorChallenge();
            }

            return DB::transaction(function () use (
                $challenge,
                $challengeKey,
                $code
            ) {
                $user = User::query()
                    ->lockForUpdate()
                    ->find($challenge['user_id']);

                if (! $user?->is_active || ! $user->two_factor_enabled) {
                    $this->consumeApiTwoFactorChallenge($challengeKey);

                    return $this->invalidApiTwoFactorChallenge();
                }

                if (! app(TwoFactorCodeVerifier::class)->verify($user, $code)) {
                    $attempts = (int) $challenge['attempts'] + 1;

                    if ($attempts >= self::API_TWO_FACTOR_MAX_ATTEMPTS) {
                        $this->consumeApiTwoFactorChallenge($challengeKey);

                        return response()->json([
                            'success' => false,
                            'message' => 'Too many verification attempts. Please try again.',
                        ], 429);
                    }

                    $challenge['attempts'] = $attempts;
                    $remainingSeconds = max(
                        1,
                        (int) $challenge['expires_at'] - now()->timestamp
                    );

                    if (! Cache::put($challengeKey, $challenge, $remainingSeconds)) {
                        throw new RuntimeException('Unable to update API 2FA challenge attempts.');
                    }

                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid verification code.',
                    ], 422);
                }

                $this->consumeApiTwoFactorChallenge($challengeKey);

                return $this->createApiAuthResource($user);
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * API Logout
     */
    // public function apiLogout(Request $request)
    // {
    //     $user = $request->user();

    //     if ($user && $request->user()->token()) {
    //         // Revoke the current access token
    //         $request->user()->token()->revoke(); // Or ->delete()
    //     }

    //     // No need to call Auth::logout() for API tokens

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Logged out successfully'
    //     ]);
    // }

    public function apiLogout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            // Revoke all tokens for this user (optional: or only revoke current token)
            $user->tokens()->delete(); // Deletes all tokens
            // Or only revoke current token if you want:
            // $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    private function createApiTwoFactorChallenge(User $user): string
    {
        $challengeId = bin2hex(random_bytes(32));
        $expiresAt = now()->addMinutes(self::API_TWO_FACTOR_TTL_MINUTES);
        $challengeKey = 'api:two-factor:challenge:'.hash('sha256', $challengeId);

        if (! Cache::add($challengeKey, [
            'user_id' => $user->getKey(),
            'attempts' => 0,
            'expires_at' => $expiresAt->timestamp,
        ], $expiresAt)) {
            throw new RuntimeException('Unable to store API 2FA challenge.');
        }

        return $challengeId;
    }

    private function consumeApiTwoFactorChallenge(string $challengeKey): void
    {
        if (! Cache::forget($challengeKey)) {
            throw new RuntimeException('Unable to consume API 2FA challenge.');
        }
    }

    private function invalidApiTwoFactorChallenge(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Invalid or expired 2FA challenge.',
        ], 401);
    }

    private function createApiAuthResource(User $user): AuthResource
    {
        $token = $user->createToken('API Token')->accessToken;
        $role = $user->getRoleNames()->first();

        return new AuthResource($user, $role, $token, null);
    }
}
