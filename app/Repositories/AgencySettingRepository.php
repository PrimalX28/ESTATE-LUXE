<?php

namespace App\Repositories;

use App\Contracts\AgencySettingInterface;
use App\Models\AgencySetting;

class AgencySettingRepository implements AgencySettingInterface
{
    public function getSingleton(): ?AgencySetting
    {
        return AgencySetting::query()
            ->with([
                'address.ward.township.district.stateRegion.country',
            ])
            ->find(1);
    }

    public function getTimezone(): ?string
    {
        return AgencySetting::query()->whereKey(1)->value('timezone');
    }

    public function persist(array $attributes): AgencySetting
    {
        $setting = AgencySetting::query()->lockForUpdate()->find(1);

        if (! $setting) {
            $setting = new AgencySetting();
            $setting->id = 1;
        }

        unset($attributes['id']);
        $setting->fill($attributes);
        $setting->id = 1;
        $setting->save();

        return $setting->fresh(['address.ward.township.district.stateRegion.country']);
    }
}
