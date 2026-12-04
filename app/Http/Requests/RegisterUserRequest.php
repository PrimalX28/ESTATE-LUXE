<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // allow all users to register
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'recaptcha_token' => ['nullable', 'string'],
            'image' => [
                'nullable',
                'file',           // ensures it's an uploaded file
                'image',          // must be an image
                'mimes:jpg,jpeg,png,gif',
                'max:2048',       // 2MB
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $name = trim(implode(' ', array_filter([
                $this->input('first_name'),
                $this->input('middle_name'),
                $this->input('last_name'),
            ], static fn ($part): bool => is_string($part) && trim($part) !== '')));

            if (mb_strlen($name) > 255) {
                $validator->errors()->add('first_name', 'The combined name may not exceed 255 characters.');
            }
        });
    }
}
