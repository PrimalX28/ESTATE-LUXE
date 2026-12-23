<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgentInquiryAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Agent');
    }

    public function rules(): array
    {
        return [
            'inquiry_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
            'customer_id' => ['prohibited'],
            'property_id' => ['prohibited'],
            'status' => ['prohibited'],
            'created_by' => ['prohibited'],
            'appointment_type' => [
                'sometimes',
                'string',
                Rule::in(['property_viewing', 'consultation', 'follow_up', 'other']),
            ],
            'scheduled_at' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after:now',
            ],
            'duration_minutes' => [
                'required',
                'integer',
                'min:1',
                'max:480',
            ],
            'location' => [
                'required',
                'string',
                Rule::in(['At property location', 'At agency office']),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'scheduled_at.after' => 'The appointment must be scheduled for a future date and time.',
            'duration_minutes.max' => 'The appointment duration cannot exceed 480 minutes.',
            'location.in' => 'Choose At property location or At agency office.',
        ];
    }
}
