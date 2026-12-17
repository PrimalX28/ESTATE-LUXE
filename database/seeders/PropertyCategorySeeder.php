<?php

namespace Database\Seeders;

use App\Models\PropertyCategory;
use Illuminate\Database\Seeder;

class PropertyCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Residential',
                'slug' => 'residential',
                'description' => 'Homes and other residential properties.',
            ],
            [
                'name' => 'Commercial',
                'slug' => 'commercial',
                'description' => 'Office, retail, and other commercial properties.',
            ],
            [
                'name' => 'Land',
                'slug' => 'land',
                'description' => 'Residential and undeveloped land properties.',
            ],
            [
                'name' => 'Industrial',
                'slug' => 'industrial',
                'description' => 'Warehouses and other industrial properties.',
            ],
        ];

        foreach ($categories as $category) {
            PropertyCategory::query()->firstOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
