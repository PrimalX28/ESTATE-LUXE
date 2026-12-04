<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mediable_type' => ['required', 'string', 'max:255'],
            'mediable_id' => ['required', 'integer', 'min:1'],
            'collection_name' => ['sometimes', 'string', 'max:255'],
            'disk' => ['sometimes', 'string', 'max:50'],
            'file_path' => ['required', 'string', 'max:255'],
            'original_name' => ['nullable', 'string', 'max:255'],
            'mime_type' => ['required', 'string', 'max:100'],
            'file_size' => ['required', 'integer', 'min:0'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'width' => ['nullable', 'integer', 'min:1'],
            'height' => ['nullable', 'integer', 'min:1'],
            'is_primary' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'uploaded_by' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
