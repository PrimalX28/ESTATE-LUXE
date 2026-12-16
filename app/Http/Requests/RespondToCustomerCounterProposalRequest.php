<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RespondToCustomerCounterProposalRequest extends FormRequest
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
            'decision' => ['required', 'string', 'in:accepted,declined'],
            'reason' => ['required_if:decision,declined', 'string', 'max:2000'],
            'appointment_id' => ['prohibited'],
            'proposal_id' => ['prohibited'],
            'customer_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
            'actor_id' => ['prohibited'],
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
                    $this->input('decision') !== 'declined'
                    || $validator->errors()->has('reason')
                ) {
                    return;
                }

                if (trim((string) $this->input('reason')) === '') {
                    $validator->errors()->add('reason', 'A decline reason is required.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'decision.in' => 'Choose whether to accept or decline the counter-proposal.',
            'reason.required_if' => 'A reason is required to decline the counter-proposal.',
            'reason.max' => 'The decline reason may not be greater than 2,000 characters.',
        ];
    }
}
