<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RespondToCustomerRescheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! $user->is_active) {
            return false;
        }

        $activeRole = $this->attributes->get('activeRole');
        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($user);
        }

        return $activeRole?->name === 'Agent';
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:accepted,declined,countered'],
            'counter_datetime' => [
                'required_if:decision,countered',
                'date_format:Y-m-d\TH:i',
                'after:now',
            ],
            'reason' => [
                'required_if:decision,declined,countered',
                'string',
                'max:2000',
            ],
            'appointment_id' => ['prohibited'],
            'proposal_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
            'customer_id' => ['prohibited'],
            'actor_id' => ['prohibited'],
            'reviewer_id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'direction' => ['prohibited'],
            'proposed_by' => ['prohibited'],
            'proposed_datetime' => ['prohibited'],
            'scheduled_at' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    ! in_array($this->input('decision'), ['declined', 'countered'], true)
                    || $validator->errors()->has('reason')
                ) {
                    return;
                }

                if (trim((string) $this->input('reason')) === '') {
                    $validator->errors()->add('reason', 'A reason is required.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'decision.in' => 'Choose whether to accept, decline, or counter-propose.',
            'counter_datetime.required_if' => 'A counter-proposed date and time is required.',
            'counter_datetime.after' => 'The counter-proposed date and time must be in the future.',
            'reason.required_if' => 'A reason is required for declining or counter-proposing.',
            'reason.max' => 'The reason may not be greater than 2,000 characters.',
        ];
    }
}
