<?php

namespace App\Http\Controllers\Web;

use App\Models\Favorite;
use App\Models\PropertyCategory;
use App\Models\User;
use App\Services\PropertyService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PublicHomeController
{
    public function __invoke(Request $request, PropertyService $propertyService): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category_id' => $request->query('category_id', ''),
            'purpose' => $request->query('purpose', ''),
            'currency' => $request->query('currency', ''),
            'min_price' => $request->query('min_price', ''),
            'max_price' => $request->query('max_price', ''),
            'min_bedrooms' => $request->query('min_bedrooms', ''),
            'min_bathrooms' => $request->query('min_bathrooms', ''),
        ];

        $properties = $propertyService->getPublicHomePageProperties($filters);
        $user = $request->user();
        $isCustomer = $user instanceof User
            && (bool) $user->is_active
            && AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME);

        if ($isCustomer) {
            $propertyIds = collect($properties['catalog'])
                ->concat($properties['featured'])
                ->pluck('property_id')
                ->filter()
                ->unique()
                ->values();
            $favoritePropertyIds = Favorite::query()
                ->where('user_id', $user->getKey())
                ->whereIn('property_id', $propertyIds)
                ->pluck('property_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            foreach (['catalog', 'featured'] as $collection) {
                $properties[$collection] = array_map(
                    function (array $property) use ($favoritePropertyIds): array {
                        $propertyId = (int) $property['property_id'];
                        $roleParameters = [
                            'roleSlug' => 'customer',
                            'property' => $propertyId,
                        ];

                        return array_merge($property, [
                            'is_favorite' => in_array($propertyId, $favoritePropertyIds, true),
                            'favorite_url' => route('role.properties.favorites.store', $roleParameters),
                            'unfavorite_url' => route('role.properties.favorites.destroy', $roleParameters),
                        ]);
                    },
                    $properties[$collection]
                );
            }
        }

        return view('home', [
            'featuredProperties' => $properties['featured'],
            'catalogProperties' => $properties['catalog'],
            'isCustomer' => $isCustomer,
            'aboutMetrics' => $propertyService->getPublicAboutMetrics(),
            'search' => $filters['search'],
            'filters' => $filters,
            'categories' => PropertyCategory::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'currencies' => $propertyService->getAvailableCatalogCurrencies(),
        ]);
    }
}
