<?php

namespace App\Http\Requests;

use App\Models\ConsultationRequest;
use Closure;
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
            'contact' => [
                'required',
                'string',
                'max:120',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    $contact = trim((string) $value);
                    $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL) !== false;
                    $isPhone = preg_match('/^\+?[0-9\s().-]{7,20}$/D', $contact) === 1;

                    if (! $isEmail && ! $isPhone) {
                        $fail('Enter a valid email address or phone number.');
                    }
                },
            ],
            'interest_type' => ['required', 'string', Rule::in(ConsultationRequest::interestTypes())],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your full name.',
            'contact.required' => 'Please provide an email address or phone number.',
            'contact.max' => 'Your contact details must not exceed 120 characters.',
            'interest_type.required' => 'Please select what you are interested in.',
            'interest_type.in' => 'Please select a valid interest option.',
            'message.required' => 'Please add a short message or brief.',
        ];
    }
}
