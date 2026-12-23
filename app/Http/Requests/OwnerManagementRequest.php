<?php

namespace App\Http\Requests;

use App\Models\PropertyOwner;
use Illuminate\Foundation\Http\FormRequest;

class OwnerManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if ($this->isMethod('post')) {
            return $user->can('create', PropertyOwner::class);
        }

        $owner = $this->route('owner');

        return $owner instanceof PropertyOwner
            && $user->can('update', $owner);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
