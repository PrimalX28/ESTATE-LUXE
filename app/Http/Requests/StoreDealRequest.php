<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDealRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'inquiry_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
            ],
            'agent_id' => ['prohibited'],
            'agreed_amount' => ['prohibited'],
            'currency' => ['prohibited'],
            'agreed_currency' => ['prohibited'],
            'customer_agreed_at' => ['prohibited'],
            'agent_agreed_at' => ['prohibited'],
            'agent_agreed_assignment_id' => ['prohibited'],
            'completed_at' => ['prohibited'],
            'status' => ['prohibited'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'inquiry_id.required' => 'Select an inquiry to convert into a Deal.',
            'inquiry_id.integer' => 'Select a valid inquiry.',
            'inquiry_id.min' => 'Select a valid inquiry.',
            'agent_id.prohibited' => 'The Agent is determined by the inquiry\'s current active assignment.',
            'agreed_amount.prohibited' => 'The agreed amount is taken from the confirmed inquiry terms.',
            'currency.prohibited' => 'The currency is taken from the confirmed inquiry terms.',
            'agreed_currency.prohibited' => 'The currency is taken from the confirmed inquiry terms.',
            'customer_agreed_at.prohibited' => 'Agreement confirmation timestamps cannot be supplied.',
            'agent_agreed_at.prohibited' => 'Agreement confirmation timestamps cannot be supplied.',
            'agent_agreed_assignment_id.prohibited' => 'Agreement assignment details cannot be supplied.',
            'completed_at.prohibited' => 'Completion details cannot be supplied during Deal creation.',
            'status.prohibited' => 'New Deals are always created with pending status.',
        ];
    }
}
