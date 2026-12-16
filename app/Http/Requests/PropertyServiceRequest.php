<?php

namespace App\Http\Requests;

use App\Models\Media;
use App\Models\Property;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\Validation\Validator;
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

        ];

        if ($this->isMethod('post')) {
            $rules += [
                'image' => [
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],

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
        } elseif ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules += [
                'image' => ['prohibited'],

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
            ];
        }

        if (
            $this->isFeaturedAdmin()
            && ($this->isMethod('post') || $this->isMethod('put') || $this->isMethod('patch'))
        ) {
            $rules['is_featured'] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->isFeaturedAdmin() && $this->exists('is_featured')) {
                $validator->errors()->add('is_featured', 'Only an Admin may change Featured status.');
            }

            if (! $this->isMethod('put') && ! $this->isMethod('patch')) {
                return;
            }

            $images = $this->file('images', []);

            if (! is_array($images) || $images === []) {
                return;
            }

            $propertyId = $this->route('id');
            $property = is_numeric($propertyId)
                ? Property::query()->find((int) $propertyId)
                : null;

            if (! $property) {
                return;
            }

            $existingImageCount = $property->media()
                ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                ->count();
            $remainingSlots = max(0, 12 - $existingImageCount);

            if (count($images) > $remainingSlots) {
                $validator->errors()->add(
                    'images',
                    sprintf(
                        'This property can have up to 12 gallery images. You can add %d more image%s.',
                        $remainingSlots,
                        $remainingSlots === 1 ? '' : 's'
                    )
                );
            }
        });
    }

    private function isFeaturedAdmin(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin');
    }
}
