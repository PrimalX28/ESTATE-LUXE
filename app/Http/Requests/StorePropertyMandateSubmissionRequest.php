<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyMandateSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'location' => ['required', 'string', 'max:160'],
            'tenure' => ['required', 'string', Rule::in(['sale', 'lease', 'off_market'])],
            'architect' => ['nullable', 'string', 'max:160'],
            'contact_email' => ['required', 'email', 'max:255'],
            'notes' => ['required', 'string', 'max:2000'],
        ];
    }
}
