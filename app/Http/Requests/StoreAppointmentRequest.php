<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Role;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    private const ELIGIBLE_INQUIRY_STATUSES = ['new', 'assigned', 'contacted'];

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $activeRole = $this->attributes->get('activeRole');
        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($user);
        }

        return $activeRole?->name === 'Admin'
            && $user->can('viewAny', Appointment::class);
    }

    public function rules(): array
    {
        return [
            'inquiry_id' => [
                'required',
                'integer',
                Rule::exists('inquiries', 'id')
                    ->where(fn ($query) => $query->whereIn('status', self::ELIGIBLE_INQUIRY_STATUSES)),
            ],
            'agent_id' => ['prohibited'],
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
                'max:2147483647',
            ],
            'location' => [
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'inquiry_id.exists' => 'Select an inquiry that is new, assigned, or contacted.',
            'agent_id.prohibited' => 'Appointment assignment is determined by the Property.',
            'scheduled_at.after' => 'The appointment must be scheduled for a future date and time.',
        ];
    }
}
