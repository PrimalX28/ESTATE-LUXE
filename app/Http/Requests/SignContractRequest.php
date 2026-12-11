<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;

class SignContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && (
                AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME)
                || AdminDashboardAccess::hasActiveRole($user, 'Agent')
            );
    }

    public function rules(): array
    {
        return [
            'acknowledgment' => ['required', 'accepted'],
            'signer_id' => ['missing'],
            'signer_role' => ['missing'],
            'user_id' => ['missing'],
            'role' => ['missing'],
        ];
    }
}
