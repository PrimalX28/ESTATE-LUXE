<?php

namespace App\Http\Requests;

use App\Contracts\PropertyListingInterface;
use App\Models\Property;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $propertyId = $this->routeId('propertyId');

        if ($user === null || $propertyId === null) {
            return false;
        }

        $property = Property::query()->find($propertyId);

        if ($property === null || ! $user->can('update', $property)) {
            return false;
        }

        if ($this->isMethod('post')) {
            return true;
        }

        if (! $this->isMethod('put') && ! $this->isMethod('patch')) {
            return false;
        }

        $listingId = $this->routeId('listingId');

        if ($listingId === null) {
            return false;
        }

        try {
            app(PropertyListingInterface::class)->findForProperty($propertyId, $listingId);
        } catch (ModelNotFoundException) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $presence = $creating ? 'required' : 'sometimes';
        $propertyId = $this->routeId('propertyId');
        $listingId = $creating ? null : $this->routeId('listingId');

        $uniquePurpose = Rule::unique('property_listings', 'purpose')
            ->where(fn ($query) => $query->where('property_id', $propertyId));

        if ($listingId !== null) {
            $uniquePurpose->ignore($listingId);
        }

        return [
            'purpose' => [
                $presence,
                'string',
                Rule::in(['sale', 'rent']),
                $uniquePurpose,
            ],
            'price' => [
                $presence,
                'numeric',
                'gt:0',
                'max:9999999999999.99',
                'decimal:0,2',
            ],
            'currency' => [$presence, 'string', 'max:10'],
            'listing_status' => [
                $presence,
                'string',
                Rule::in(['available', 'reserved', 'sold', 'rented']),
            ],
            'published_at' => [
                $creating ? 'nullable' : 'sometimes',
                'nullable',
                'date',
            ],
        ];
    }

    private function routeId(string $parameter): ?int
    {
        $value = $this->route($parameter);

        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $id === false ? null : $id;
    }
}
