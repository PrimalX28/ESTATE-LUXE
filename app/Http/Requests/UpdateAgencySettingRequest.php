<?php

namespace App\Http\Requests;

use App\Models\AgencySetting;
use App\Support\AdminDashboardAccess;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgencySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $activeRole = $this->attributes->get('activeRole')
            ?? AdminDashboardAccess::activeRole($user);

        return $activeRole?->name === 'Admin'
            && $user->can('manage settings');
    }

    public function rules(): array
    {
        $timezones = DateTimeZone::listIdentifiers();
        $countryId = $this->input('country_id');
        $stateId = $this->input('state_id');
        $districtId = $this->input('district_id');
        $townshipId = $this->input('township_id');
        $countryId = is_scalar($countryId) ? $countryId : null;
        $stateId = is_scalar($stateId) ? $stateId : null;
        $districtId = is_scalar($districtId) ? $districtId : null;
        $townshipId = is_scalar($townshipId) ? $townshipId : null;

        return [
            'agency_name' => ['required', 'string', 'max:255'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'home_background_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^\+?[0-9][0-9\s().-]{5,29}$/',
            ],
            'house_number' => ['nullable', 'string', 'max:50'],
            'building_name' => ['nullable', 'string', 'max:150'],
            'address_line' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'country_id' => [
                'required',
                'integer',
                Rule::exists('countries', 'id'),
            ],
            'state_id' => [
                'required',
                'integer',
                Rule::exists('state_regions', 'id')->where('country_id', $countryId),
            ],
            'district_id' => [
                'required',
                'integer',
                Rule::exists('districts', 'id')->where('state_region_id', $stateId),
            ],
            'township_id' => [
                'required',
                'integer',
                Rule::exists('townships', 'id')->where('district_id', $districtId),
            ],
            'ward_id' => [
                'required',
                'integer',
                Rule::exists('wards', 'id')->where('township_id', $townshipId),
            ],
            'currency' => [
                'required',
                'string',
                'max:10',
                Rule::in(['USD', 'MMK', 'SGD', 'THB']),
            ],
            'timezone' => [
                'required',
                'string',
                'max:100',
                Rule::in($timezones),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'agency_name.required' => 'The agency name is required.',
            'agency_name.max' => 'The agency name may not exceed 255 characters.',
            'email.email' => 'Enter a valid agency email address.',
            'email.max' => 'The agency email may not exceed 255 characters.',
            'phone.regex' => 'Enter a valid agency phone number.',
            'phone.max' => 'The agency phone may not exceed 30 characters.',
            'address_line.required' => 'Enter the agency street or address line.',
            'address_line.max' => 'The agency address line may not exceed 255 characters.',
            'country_id.required' => 'Select a country.',
            'country_id.exists' => 'Select a valid country.',
            'state_id.required' => 'Select a state or region.',
            'state_id.exists' => 'Select a state or region within the selected country.',
            'district_id.required' => 'Select a district.',
            'district_id.exists' => 'Select a district within the selected state or region.',
            'township_id.required' => 'Select a township.',
            'township_id.exists' => 'Select a township within the selected district.',
            'ward_id.required' => 'Select a ward.',
            'ward_id.exists' => 'Select a ward within the selected township.',
            'currency.in' => 'Select one of the supported currencies.',
            'timezone.in' => 'Select a valid IANA timezone.',
        ];
    }
}
