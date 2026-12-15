<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondToAppointmentProposalRequest extends FormRequest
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
            'decision' => ['required', 'string', Rule::in(['accepted', 'declined'])],
            'status' => ['prohibited'],
            'scheduled_at' => ['prohibited'],
            'notes' => ['prohibited'],
            'customer_message' => ['prohibited'],
            'agent_id' => ['prohibited'],
        ];
    }
}
