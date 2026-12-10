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

        return [
            'agency_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^\+?[0-9][0-9\s().-]{5,29}$/',
            ],
            'address_id' => [
                'required',
                'integer',
                Rule::exists('addresses', 'id')->whereNotNull('ward_id'),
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
            'address_id.required' => 'Select an agency address.',
            'address_id.exists' => 'The selected agency address is invalid.',
            'currency.in' => 'Select one of the supported currencies.',
            'timezone.in' => 'Select a valid IANA timezone.',
        ];
    }
}
