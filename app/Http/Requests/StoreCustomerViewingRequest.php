<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerViewingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME);
    }

    public function rules(): array
    {
        return [
            'property_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('properties', 'id')->where(
                    fn ($query) => $query
                        ->whereNull('deleted_at')
                        ->where('approval_status', 'approved')
                ),
            ],
            'preferred_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],
            'preferred_time' => [
                'required',
                'date_format:H:i',
            ],
            'location' => [
                'required',
                'string',
                Rule::in(['At agency office']),
            ],
            'customer_message' => ['nullable', 'string', 'max:2000'],
            'recaptcha_token' => ['required', 'string'],
            'inquiry_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
            'scheduled_at' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'property_id.exists' => 'Select an available property for the viewing.',
            'preferred_date.after_or_equal' => 'Choose today or a later date.',
            'location.in' => 'Only At agency office is currently available for viewing requests.',
            'recaptcha_token.required' => 'Security verification is required. Please try again.',
        ];
    }
}
