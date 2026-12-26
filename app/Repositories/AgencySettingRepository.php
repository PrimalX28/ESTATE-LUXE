<?php

namespace App\Repositories;

use App\Contracts\AgencySettingInterface;
use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\Property;
use Illuminate\Support\Arr;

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
        $addressFields = [
            'ward_id',
            'house_number',
            'building_name',
            'address_line',
            'unit',
            'postal_code',
            'latitude',
            'longitude',
        ];
        $addressAttributes = Arr::only($attributes, $addressFields);
        $attributes = Arr::except($attributes, [
            ...$addressFields,
            'country_id',
            'state_id',
            'district_id',
            'township_id',
        ]);

        $setting = AgencySetting::query()->lockForUpdate()->find(1);

        if (! $setting) {
            $setting = new AgencySetting();
            $setting->id = 1;
        }

        $address = $setting->address_id
            ? Address::query()->lockForUpdate()->find($setting->address_id)
            : null;

        if ($address && Property::withTrashed()->where('address_id', $address->getKey())->exists()) {
            $address = null;
        }

        $address ??= new Address();
        $address->fill($addressAttributes);
        $address->save();

        unset($attributes['id']);
        $setting->fill($attributes);
        $setting->address_id = $address->getKey();
        $setting->id = 1;
        $setting->save();

        return $setting->fresh(['address.ward.township.district.stateRegion.country']);
    }
}
