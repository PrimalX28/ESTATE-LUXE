<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $isApi = $request->is('api/*');
        $guardName = $isApi ? 'api' : 'web';
        $guard = Auth::guard($guardName);

        $user = $guard->user();

        if (! $user || $user->is_active) {
            return $next($request);
        }

        if (! $isApi) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        if ($isApi || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact an administrator.',
            ], 403);
        }

        return redirect()
            ->route('login')
            ->withErrors([
                'email' => 'Your account has been deactivated. Please contact an administrator.',
            ]);
    }
}
