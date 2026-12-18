<?php

namespace App\Http\Controllers\Web;

use App\Models\PropertyCategory;
use App\Services\PropertyService;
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

        return view('home', [
            'featuredProperties' => $properties['featured'],
            'catalogProperties' => $properties['catalog'],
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
