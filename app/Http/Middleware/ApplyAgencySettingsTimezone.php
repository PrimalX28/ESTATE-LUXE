<?php

namespace App\Http\Middleware;

use App\Services\AgencySettingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyAgencySettingsTimezone
{
    public function __construct(
        private AgencySettingService $agencySettingService
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $previousTimezone = config('app.timezone', 'UTC');
        $previousPhpTimezone = date_default_timezone_get();

        try {
            $this->agencySettingService->applyConfiguredTimezone();

            return $next($request);
        } finally {
            config(['app.timezone' => $previousTimezone]);
            date_default_timezone_set($previousPhpTimezone);
        }
    }
}
