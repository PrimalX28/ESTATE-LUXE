<?php

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Seeder;

class PropertyFeatureSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Air Conditioning',
            'Parking',
            'Swimming Pool',
            'Garden',
            '24/7 Security',
            'Balcony',
            'Elevator',
            'Backup Generator',
            'Furnished',
        ] as $name) {
            Feature::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }
    }
}
