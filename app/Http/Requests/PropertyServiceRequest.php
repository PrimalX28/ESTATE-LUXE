<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('property_categories', 'id'),
            ],

            'owner_id' => [
                'required',
                'integer',
                Rule::exists('property_owners', 'id'),
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'area' => [
                'nullable',
                'numeric',
                'gt:0',
            ],

            'area_unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'bedrooms' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'bathrooms' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'garage_spaces' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'address_id' => [
                'required',
                'integer',
                Rule::exists('addresses', 'id')
                    ->whereNotNull('ward_id'),
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }
}
