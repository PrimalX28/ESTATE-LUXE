<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CancelCustomerAppointmentRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:2000'],
            'customer_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
            'appointment_id' => ['prohibited'],
            'status' => ['prohibited'],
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
}
