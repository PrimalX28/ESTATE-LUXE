<?php

namespace Database\Seeders;

use App\Models\PropertyCategory;
use App\Models\PropertyType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PropertyTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'residential' => ['Detached Villa', 'Condominium', 'Penthouse', 'Townhouse'],
            'commercial' => ['Office Suite', 'Retail Shophouse'],
            'land' => ['Residential Land'],
            'industrial' => ['Warehouse'],
        ];

        foreach ($types as $categorySlug => $typeNames) {
            $category = PropertyCategory::query()
                ->where('slug', $categorySlug)
                ->first();

            if ($category === null) {
                continue;
            }

            foreach ($typeNames as $name) {
                PropertyType::query()->firstOrCreate(
                    [
                        'property_category_id' => $category->id,
                        'slug' => Str::slug($name),
                    ],
                    [
                        'name' => $name,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
