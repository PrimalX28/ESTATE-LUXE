<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCustomerRescheduleRequest extends FormRequest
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
            'requested_datetime' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after:now',
            ],
            'reason' => ['required', 'string', 'max:2000'],
            'customer_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
            'appointment_id' => ['prohibited'],
            'direction' => ['prohibited'],
            'proposed_by' => ['prohibited'],
            'proposed_datetime' => ['prohibited'],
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
                    $validator->errors()->add('reason', 'A reason for the reschedule request is required.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'requested_datetime.after' => 'The requested date and time must be in the future.',
            'reason.required' => 'A reason for the reschedule request is required.',
            'reason.max' => 'The reason may not be greater than 2,000 characters.',
        ];
    }
}
