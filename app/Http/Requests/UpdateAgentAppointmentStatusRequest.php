<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Role;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgentAppointmentStatusRequest extends FormRequest
{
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

        if ($activeRole?->name !== 'Agent') {
            return false;
        }

        $appointment = $this->resolveAppointment();

        if ($appointment === null) {
            // Let the controller/service return the standard not-found response.
            return true;
        }

        return $user->can('updateStatusAsAgent', $appointment);
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    Appointment::STATUS_CONFIRMED,
                    Appointment::STATUS_IN_PROGRESS,
                    Appointment::STATUS_COMPLETED,
                    Appointment::STATUS_NO_SHOW,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Select the new appointment status.',
            'status.in' => 'The requested appointment status is not allowed.',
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
