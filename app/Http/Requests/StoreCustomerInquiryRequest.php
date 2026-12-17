<?php

namespace App\Http\Requests;

use App\Models\Inquiry;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'property_listing_id' => [
                'required',
                'integer',
                Rule::exists('property_listings', 'id')
                    ->where(function ($query): void {
                        $query
                            ->where('property_id', (int) $this->route('property'))
                            ->whereRaw('LOWER(listing_status) = ?', ['available']);
                    }),
            ],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'recaptcha_token' => ['required', 'string'],
            'agent_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'property_listing_id.required' => 'Select an available listing for this property.',
            'property_listing_id.integer' => 'Select a valid listing.',
            'property_listing_id.exists' => 'The selected listing is not available for this property.',
            'recaptcha_token.required' => 'Security verification is required. Please try again.',
            'agent_id.prohibited' => 'Agent assignment is determined by the Property.',
        ];
    }
}
