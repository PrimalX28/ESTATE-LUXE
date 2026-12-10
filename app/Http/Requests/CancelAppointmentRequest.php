<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Role;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CancelAppointmentRequest extends FormRequest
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

        if ($activeRole?->name !== 'Admin') {
            return false;
        }

        $appointment = $this->resolveAppointment();

        if ($appointment === null) {
            // Let the controller/service return the standard not-found response.
            return true;
        }

        return $user->can('cancel', $appointment);
    }

    public function rules(): array
    {
        return [
            'reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('reason')) {
                    return;
                }

                if (trim((string) $this->input('reason')) === '') {
                    $validator->errors()->add('reason', 'A cancellation reason is required.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'A cancellation reason is required.',
            'reason.max' => 'The cancellation reason may not be greater than 2,000 characters.',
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
