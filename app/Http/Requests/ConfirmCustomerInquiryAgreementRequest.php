<?php

namespace App\Http\Requests;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfirmCustomerInquiryAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        $inquiry = $this->resolveInquiry();

        if ($inquiry === null) {
            return true;
        }

        return $user->can('confirmAgreementAsCustomer', $inquiry);
    }

    public function rules(): array
    {
        return [
            'agreed_amount' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999.99',
                'decimal:0,2',
            ],
            'agreed_currency' => [
                'bail',
                'required',
                'string',
                'max:10',
                Rule::in(['USD', 'MMK', 'SGD', 'THB']),
            ],
            'inquiry_id' => ['missing'],
            'agent_id' => ['missing'],
            'customer_agreed_at' => ['missing'],
            'agent_agreed_at' => ['missing'],
            'agent_agreed_assignment_id' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'agreed_currency.in' => 'Select one of the supported currencies.',
        ];
    }

    private function resolveInquiry(): ?Inquiry
    {
        $inquiry = $this->route('inquiry') ?? $this->route('id');

        if ($inquiry instanceof Inquiry) {
            return $inquiry;
        }

        if (! is_int($inquiry) && ! is_string($inquiry)) {
            return null;
        }

        $inquiryId = filter_var($inquiry, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($inquiryId === false) {
            return null;
        }

        return Inquiry::query()->find($inquiryId);
    }
}
