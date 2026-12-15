<?php

namespace App\Http\Controllers\Web;

use App\Services\PropertyService;
use Illuminate\Contracts\View\View;

class PublicHomeController
{
    public function __invoke(PropertyService $propertyService): View
    {
        $properties = $propertyService->getPublicHomePageProperties();

        return view('home', [
            'featuredProperties' => $properties['featured'],
            'catalogProperties' => $properties['catalog'],
        ]);
    }
}
