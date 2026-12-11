<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDealRequest extends FormRequest
{
    private const STATUSES = ['pending', 'completed', 'cancelled'];

    public function rules(): array
    {
        return [
            'inquiry_id' => ['prohibited'],
            'agent_id' => ['prohibited'],
            'agreed_amount' => ['prohibited'],
            'currency' => ['prohibited'],
            'completed_at' => ['prohibited'],
            'status' => [
                'required',
                'string',
                Rule::in(self::STATUSES),
            ],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'agreed_amount.prohibited' => 'The agreed amount cannot be changed after Deal creation.',
            'currency.prohibited' => 'The currency cannot be changed after Deal creation.',
            'completed_at.prohibited' => 'The completion time is managed from the Deal status.',
            'status.in' => 'Select a valid deal status.',
        ];
    }
}
