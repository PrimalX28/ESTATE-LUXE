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
        $rules = [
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
                'max:99999999.99',
                'decimal:0,2',
            ],

            'area_unit' => [
                'nullable',
                'string',
                'max:20',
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
                'max:99.9',
                'decimal:0,1',
            ],

            'garage_spaces' => [
                'required',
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

        if ($this->isMethod('post')) {
            $rules += [
                'images' => [
                    'nullable',
                    'array',
                    'max:12',
                ],

                'images.*' => [
                    'file',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],

                'primary_image_index' => [
                    'nullable',
                    'integer',
                    'min:0',
                    Rule::in(array_keys((array) $this->file('images', []))),
                ],

                'purpose' => [
                    'required',
                    'string',
                    Rule::in(['sale', 'rent']),
                ],
                'price' => [
                    'required',
                    'numeric',
                    'gt:0',
                    'max:9999999999999.99',
                    'decimal:0,2',
                ],
                'currency' => [
                    'required',
                    'string',
                    Rule::in(['USD', 'MMK', 'SGD', 'THB']),
                ],
                'listing_status' => [
                    'required',
                    'string',
                    Rule::in(['available', 'reserved', 'sold', 'rented']),
                ],
            ];
        }

        return $rules;
    }
}
