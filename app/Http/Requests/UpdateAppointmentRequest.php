<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAppointmentRequest extends FormRequest
{
    private const APPOINTMENT_TYPES = [
        'property_viewing',
        'consultation',
        'follow_up',
        'other',
    ];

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

        if ($activeRole?->name !== 'Admin') {
            return false;
        }

        $appointment = $this->resolveAppointment();

        if ($appointment === null) {
            // Let the controller/service return the standard not-found response.
            return true;
        }

        return $user->can('update', $appointment);
    }

    public function rules(): array
    {
        $appointment = $this->resolveAppointment();
        $allowedTypes = Appointment::query()
            ->select('appointment_type')
            ->distinct()
            ->pluck('appointment_type')
            ->merge(self::APPOINTMENT_TYPES)
            ->when($appointment !== null, fn ($types) => $types->push($appointment->appointment_type))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'agent_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'appointment_type' => [
                'required',
                'string',
                Rule::in($allowedTypes),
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
                'required',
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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('agent_id') || ! $this->filled('agent_id')) {
                    return;
                }

                $agentId = filter_var($this->input('agent_id'), FILTER_VALIDATE_INT);
                if ($agentId === false) {
                    return;
                }

                $hasAgentRole = User::query()
                    ->whereKey($agentId)
                    ->whereHas('roles', static function ($roles): void {
                        $roles
                            ->where('name', 'Agent')
                            ->where('guard_name', 'web');
                    })
                    ->exists();

                if (! $hasAgentRole) {
                    $validator->errors()->add('agent_id', 'The selected user must have the Agent role.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'agent_id.required' => 'Select an active Agent for this appointment.',
            'agent_id.exists' => 'The selected Agent must be active.',
            'scheduled_at.after' => 'The appointment must be scheduled for a future date and time.',
            'location.required' => 'The appointment location is required.',
        ];
    }

    private function resolveAppointment(): ?Appointment
    {
        $appointment = $this->route('appointment');

        if ($appointment instanceof Appointment) {
            return $appointment;
        }

        $appointmentId = filter_var($appointment, FILTER_VALIDATE_INT);

        if ($appointmentId === false || $appointmentId < 1) {
            return null;
        }

        return Appointment::query()->find($appointmentId);
    }
}
