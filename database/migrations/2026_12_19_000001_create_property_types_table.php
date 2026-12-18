<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_category_id')
                ->constrained('property_categories')
                ->restrictOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['property_category_id', 'name']);
            $table->unique(['property_category_id', 'slug']);
        });

        Schema::table('properties', function (Blueprint $table): void {
            $table->foreignId('property_type_id')
                ->nullable()
                ->after('category_id')
                ->constrained('property_types')
                ->restrictOnDelete();
        });

        $defaultTypes = [
            'residential' => ['Detached Villa', 'Condominium', 'Penthouse', 'Townhouse'],
            'commercial' => ['Office Suite', 'Retail Shophouse'],
            'land' => ['Residential Land'],
            'industrial' => ['Warehouse'],
        ];
        $categoryIds = DB::table('property_categories')
            ->whereIn('slug', array_keys($defaultTypes))
            ->pluck('id', 'slug');
        $now = now();

        foreach ($defaultTypes as $categorySlug => $typeNames) {
            $categoryId = $categoryIds->get($categorySlug);
            if ($categoryId === null) {
                continue;
            }

            foreach ($typeNames as $name) {
                DB::table('property_types')->insertOrIgnore([
                    'property_category_id' => $categoryId,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropForeign(['property_type_id']);
            $table->dropColumn('property_type_id');
        });

        Schema::dropIfExists('property_types');
    }
};
