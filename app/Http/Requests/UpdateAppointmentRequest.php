<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Role;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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

        return $user->can('updateSchedule', $appointment);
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
            'agent_id' => ['prohibited'],
            'appointment_type' => [
                'sometimes',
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
                'max:480',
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
            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $appointment = $this->resolveAppointment();
            $scheduledAt = $this->input('scheduled_at');

            if (
                $appointment === null
                || $validator->errors()->has('scheduled_at')
                || ! is_string($scheduledAt)
                || $appointment->scheduled_at?->format('Y-m-d\TH:i') === $scheduledAt
            ) {
                return;
            }

            if (trim((string) $this->input('reason')) === '') {
                $validator->errors()->add(
                    'reason',
                    'A reason is required when changing the appointment schedule.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'agent_id.prohibited' => 'Appointment assignment is determined by the Property.',
            'scheduled_at.after' => 'The appointment must be scheduled for a future date and time.',
            'duration_minutes.max' => 'The appointment duration may not be greater than 480 minutes.',
            'location.required' => 'The appointment location is required.',
            'reason.max' => 'The schedule change reason may not be greater than 2,000 characters.',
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
