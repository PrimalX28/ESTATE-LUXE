<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerAppointmentRequest extends FormRequest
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
            'scheduled_at' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after:now',
            ],
            'customer_message' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'recaptcha_token' => ['required', 'string'],
            'agent_id' => ['prohibited'],
            'inquiry_id' => ['prohibited'],
            'appointment_type' => ['prohibited'],
            'duration_minutes' => ['prohibited'],
            'location' => ['prohibited'],
            'notes' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'scheduled_at.after' => 'The requested appointment date and time must be in the future.',
            'recaptcha_token.required' => 'Security verification is required. Please try again.',
            'agent_id.prohibited' => 'Appointment assignment is determined by the Property.',
        ];
    }
}
