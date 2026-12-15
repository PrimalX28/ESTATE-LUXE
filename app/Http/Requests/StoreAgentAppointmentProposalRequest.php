<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Role;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreAgentAppointmentProposalRequest extends FormRequest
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

        return $appointment === null || $user->can('updateStatusAsAgent', $appointment);
    }

    public function rules(): array
    {
        return [
            'proposed_datetime' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after:now',
            ],
            'message' => ['nullable', 'string', 'max:2000'],
            'status' => ['prohibited'],
            'scheduled_at' => ['prohibited'],
            'notes' => ['prohibited'],
            'customer_message' => ['prohibited'],
            'appointment_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'proposed_datetime.after' => 'The proposed date and time must be in the future.',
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
