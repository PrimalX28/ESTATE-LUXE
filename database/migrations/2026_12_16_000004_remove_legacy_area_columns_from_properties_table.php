<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn(['area', 'area_unit']);
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->decimal('area', 10, 2)->nullable();
            $table->string('area_unit', 20)->nullable();
        });

        DB::table('properties')->update([
            'area' => DB::raw('floor_area'),
            'area_unit' => DB::raw('floor_area_unit'),
        ]);
    }
};
