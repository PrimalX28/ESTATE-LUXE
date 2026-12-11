<?php

namespace App\Services;

use App\Contracts\AgencySettingInterface;
use App\Models\AgencySetting;
use Illuminate\Support\Facades\DB;

class AgencySettingService
{
    public const DEFAULT_AGENCY_NAME = 'ESTATE LUXE';

    public function __construct(
        private AgencySettingInterface $repository
    ) {
    }

    public function get(): ?AgencySetting
    {
        return $this->repository->getSingleton();
    }

    public function resolveAgencyName(?AgencySetting $setting): string
    {
        $agencyName = trim((string) ($setting?->agency_name ?? ''));

        return $agencyName !== '' ? $agencyName : self::DEFAULT_AGENCY_NAME;
    }

    public function update(array $attributes): AgencySetting
    {
        unset($attributes['id']);

        $setting = DB::transaction(function () use ($attributes): AgencySetting {
            return $this->repository->persist($attributes);
        });

        $this->applyTimezone($setting->timezone);

        return $setting;
    }

    public function applyConfiguredTimezone(): void
    {
        $this->applyTimezone(
            $this->repository->getTimezone() ?: config('app.timezone', 'UTC')
        );
    }

    private function applyTimezone(?string $timezone): void
    {
        $timezone = $timezone ?: config('app.timezone', 'UTC');

        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
    }
}
