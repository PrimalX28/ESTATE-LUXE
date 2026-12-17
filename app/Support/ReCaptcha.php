<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

final class ReCaptcha
{
    public static function enabled(): bool
    {
        return filled(config('services.recaptcha.site_key'))
            && filled(config('services.recaptcha.secret_key'));
    }

    public static function verify(?string $token, string $action): bool
    {
        if (! self::enabled()) {
            return true;
        }

        if (! $token) {
            return false;
        }

        $response = Http::asForm()
            ->acceptJson()
            ->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $token,
            ]);

        if (! $response->successful()) {
            return false;
        }

        $payload = $response->json();

        return ($payload['success'] ?? false)
            && ($payload['score'] ?? 0) >= 0.5
            && (empty($payload['action']) || $payload['action'] === $action);
    }

    public static function verifySubmission(?string $token, string $action): bool
    {
        if (! self::enabled()) {
            return false;
        }

        if (! is_string($token) || trim($token) === '') {
            return false;
        }

        $token = trim($token);
        $usedTokenKey = 'recaptcha:submission:used:'.hash('sha256', $token);

        if (Cache::has($usedTokenKey)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $token,
                ]);
        } catch (Throwable) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return false;
        }

        if (
            ($payload['success'] ?? false) !== true
            || (float) ($payload['score'] ?? 0) < 0.5
            || ($payload['action'] ?? null) !== $action
        ) {
            return false;
        }

        $challengeTimestamp = $payload['challenge_ts'] ?? null;

        if (! is_string($challengeTimestamp) || trim($challengeTimestamp) === '') {
            return false;
        }

        try {
            $challengeTime = Carbon::parse($challengeTimestamp);
        } catch (Throwable) {
            return false;
        }

        if (
            $challengeTime->gt(now()->addSeconds(5))
            || $challengeTime->lt(now()->subMinutes(2))
        ) {
            return false;
        }

        return Cache::add($usedTokenKey, true, now()->addMinutes(10));
    }
}
