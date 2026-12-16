<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->decimal('land_area', 10, 2)->nullable();
            $table->string('land_area_unit', 20)->nullable();
            $table->decimal('floor_area', 10, 2)->nullable();
            $table->string('floor_area_unit', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn([
                'land_area',
                'land_area_unit',
                'floor_area',
                'floor_area_unit',
            ]);
        });
    }
};
