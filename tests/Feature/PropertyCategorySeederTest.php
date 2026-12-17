<?php

namespace Tests\Feature;

use App\Models\PropertyCategory;
use Database\Seeders\PropertyCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyCategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_property_categories_are_created_active_and_repeated_seeding_does_not_duplicate_them(): void
    {
        $this->seed(PropertyCategorySeeder::class);
        $this->seed(PropertyCategorySeeder::class);

        $categories = PropertyCategory::query()
            ->orderBy('slug')
            ->get();

        $this->assertSame(
            ['commercial', 'industrial', 'land', 'residential'],
            $categories->pluck('slug')->all()
        );
        $this->assertTrue($categories->every(fn (PropertyCategory $category): bool => $category->is_active));
    }
}
