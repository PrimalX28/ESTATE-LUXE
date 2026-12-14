<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeactivateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'confirmation' => ['required', 'string', Rule::in(['DEACTIVATE'])],
        ];
    }

    public function messages(): array
    {
        return [
            'confirmation.in' => 'Type DEACTIVATE to confirm account deactivation.',
        ];
    }
}
