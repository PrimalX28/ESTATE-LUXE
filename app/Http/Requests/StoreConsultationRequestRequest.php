<?php

namespace App\Http\Requests;

use App\Models\ConsultationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultationRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120'],
            'interest_type' => ['required', 'string', Rule::in(ConsultationRequest::interestTypes())],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your full name.',
            'contact.required' => 'Please provide an email address or phone number.',
            'interest_type.required' => 'Please select what you are interested in.',
            'interest_type.in' => 'Please select a valid interest option.',
            'message.required' => 'Please add a short message or brief.',
        ];
    }
}