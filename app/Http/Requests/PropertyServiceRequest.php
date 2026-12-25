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
    private const LAND_AREA_UNITS = ['sqft', 'sqm', 'acre', 'hectare'];

    private const FLOOR_AREA_UNITS = ['sqft', 'sqm'];

    private const INLINE_ADDRESS_FIELDS = [
        'country_id',
        'state_id',
        'district_id',
        'township_id',
        'ward_id',
        'block',
        'building_name',
        'house_number',
        'street_name',
        'unit',
        'address_line',
        'postal_code',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $categoryId = $this->input('category_id');
        $categoryId = is_scalar($categoryId) ? $categoryId : null;

        $rules = [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('property_categories', 'id'),
            ],

            'property_type_id' => [
                'nullable',
                'integer',
                Rule::exists('property_types', 'id')
                    ->where('property_category_id', $categoryId)
                    ->where('is_active', true),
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

            'land_area' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:99999999.99',
                'decimal:0,2',
                'required_with:land_area_unit',
            ],

            'land_area_unit' => [
                'nullable',
                'string',
                'required_with:land_area',
                Rule::in(self::LAND_AREA_UNITS),
            ],

            'floor_area' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:99999999.99',
                'decimal:0,2',
                'required_with:floor_area_unit',
            ],

            'floor_area_unit' => [
                'nullable',
                'string',
                'required_with:floor_area',
                Rule::in(self::FLOOR_AREA_UNITS),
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

            'features' => ['sometimes', 'array'],

            'features.*' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('features', 'id')->where('is_active', true),
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'coordinates_cleared' => ['sometimes', 'boolean'],
        ];

        if ($this->isInlineAddressSubmission()) {
            $rules['address_id'] = ['prohibited'];
            $rules += $this->inlineAddressRules();
        } else {
            $addressExistsRule = Rule::exists('addresses', 'id')
                ->whereNotNull('ward_id');

            if (($this->isMethod('put') || $this->isMethod('patch')) && ! $this->isFeaturedAdmin()) {
                $user = $this->user();

                if ($user instanceof User) {
                    $addressExistsRule->where(fn ($query) => $query->whereIn(
                        'id',
                        Property::query()
                            ->whereHas('assignments', fn ($assignmentQuery) => $assignmentQuery
                                ->where('agent_id', $user->getKey())
                                ->whereNull('unassigned_at'))
                            ->select('address_id')
                    ));
                }
            }

            $rules['address_id'] = [
                'required',
                'integer',
                $addressExistsRule,
            ];

            if ($this->isMethod('put') || $this->isMethod('patch')) {
                foreach (self::INLINE_ADDRESS_FIELDS as $field) {
                    $rules[$field] = ['prohibited'];
                }
            }
        }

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

            $rules['agent_id'] = $this->isFeaturedAdmin()
                ? [
                    'nullable',
                    'integer',
                    Rule::exists('users', 'id')->where('is_active', true),
                ]
                : ['prohibited'];
        } elseif ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules += [
                'image' => ['prohibited'],
                'agent_id' => ['prohibited'],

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

                'listing_prices' => ['sometimes', 'array'],
                'listing_prices.*' => [
                    'required',
                    'numeric',
                    'gt:0',
                    'max:9999999999999.99',
                    'decimal:0,2',
                ],

                'media_ids' => ['sometimes', 'array'],
                'media_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
                'positions' => ['sometimes', 'array'],
                'positions.*' => ['required', 'integer', 'min:1', 'distinct'],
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

    public function messages(): array
    {
        return [
            'address_id.prohibited' => 'Do not submit an existing address for this inline-address form.',
            'country_id.required' => 'Select a country for the property address.',
            'country_id.integer' => 'Select a valid country.',
            'country_id.exists' => 'Select a valid country.',
            'state_id.required' => 'Select a state or region.',
            'state_id.integer' => 'Select a valid state or region.',
            'state_id.exists' => 'Select a state or region within the selected country.',
            'district_id.required' => 'Select a district.',
            'district_id.integer' => 'Select a valid district.',
            'district_id.exists' => 'Select a district within the selected state or region.',
            'township_id.required' => 'Select a township.',
            'township_id.integer' => 'Select a valid township.',
            'township_id.exists' => 'Select a township within the selected district.',
            'ward_id.required' => 'Select a ward.',
            'ward_id.integer' => 'Select a valid ward.',
            'ward_id.exists' => 'Select a ward within the selected township.',
        ];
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

            $this->validateAddressMode($validator);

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

    private function isInlineAddressSubmission(): bool
    {
        if ($this->isMethod('post')) {
            return $this->canCreateInlineAddress()
                && $this->hasAny(self::INLINE_ADDRESS_FIELDS);
        }

        return $this->isFeaturedAdmin()
            && $this->isMethod('put')
            && (
                $this->input('address_mode') === 'new'
                || (
                    ! $this->exists('address_mode')
                    && $this->hasInlineAddressValues()
                )
            );
    }

    private function hasInlineAddressValues(): bool
    {
        foreach (self::INLINE_ADDRESS_FIELDS as $field) {
            if ($this->filled($field)) {
                return true;
            }
        }

        return false;
    }

    private function validateAddressMode(Validator $validator): void
    {
        if (! $this->exists('address_mode')) {
            return;
        }

        $addressMode = $this->input('address_mode');
        if (! is_string($addressMode) || ! in_array($addressMode, ['existing', 'new'], true)) {
            $validator->errors()->add('address_mode', 'Choose either an existing address or a new address.');

            return;
        }

        if ($addressMode === 'new' && ! $this->canCreateInlineAddress()) {
            $validator->errors()->add('address_mode', 'Only an active Admin or Agent creating a property may add a new address.');
        }

        if ($addressMode === 'existing' && $this->hasInlineAddressValues()) {
            $validator->errors()->add(
                'address_mode',
                'Use either an existing address or inline address details, not both.'
            );
        }
    }

    private function inlineAddressRules(): array
    {
        $countryId = $this->input('country_id');
        $stateId = $this->input('state_id');
        $districtId = $this->input('district_id');
        $townshipId = $this->input('township_id');
        $countryId = is_scalar($countryId) ? $countryId : null;
        $stateId = is_scalar($stateId) ? $stateId : null;
        $districtId = is_scalar($districtId) ? $districtId : null;
        $townshipId = is_scalar($townshipId) ? $townshipId : null;

        return [
            'country_id' => [
                'required',
                'integer',
                Rule::exists('countries', 'id'),
            ],
            'state_id' => [
                'required',
                'integer',
                Rule::exists('state_regions', 'id')->where('country_id', $countryId),
            ],
            'district_id' => [
                'required',
                'integer',
                Rule::exists('districts', 'id')->where('state_region_id', $stateId),
            ],
            'township_id' => [
                'required',
                'integer',
                Rule::exists('townships', 'id')->where('district_id', $districtId),
            ],
            'ward_id' => [
                'required',
                'integer',
                Rule::exists('wards', 'id')->where('township_id', $townshipId),
            ],
            'block' => ['nullable', 'string', 'max:100'],
            'building_name' => ['nullable', 'string', 'max:150'],
            'house_number' => ['nullable', 'string', 'max:50'],
            'street_name' => ['nullable', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:50'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'coordinates_cleared' => ['sometimes', 'boolean'],
        ];
    }

    private function isFeaturedAdmin(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin');
    }

    private function canCreateInlineAddress(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && (
                $this->isFeaturedAdmin()
                || (
                    $this->isMethod('post')
                    && AdminDashboardAccess::hasActiveRole($user, 'Agent')
                )
            );
    }
}
