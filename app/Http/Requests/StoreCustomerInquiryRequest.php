<?php

namespace App\Http\Requests;

use App\Models\Inquiry;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        $activeRole = $this->attributes->get('activeRole');
        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($user);
        }

        return $activeRole?->name === CustomerRole::NAME
            && $user->can('create', Inquiry::class);
    }

    public function rules(): array
    {
        return [
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }
}
