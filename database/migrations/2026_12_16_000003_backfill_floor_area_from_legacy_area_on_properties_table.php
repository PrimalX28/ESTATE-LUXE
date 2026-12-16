<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BACKFILL_TRACKING_TABLE = 'property_area_backfill_20261216';

    public function up(): void
    {
        Schema::create(self::BACKFILL_TRACKING_TABLE, function (Blueprint $table): void {
            $table->unsignedBigInteger('property_id')->primary();
            $table->decimal('floor_area_value', 10, 2)->nullable();
            $table->string('floor_area_unit_value', 20)->nullable();
            $table->boolean('floor_area_was_backfilled')->default(false);
            $table->boolean('floor_area_unit_was_backfilled')->default(false);
        });

        DB::table(self::BACKFILL_TRACKING_TABLE)->insertUsing(
            [
                'property_id',
                'floor_area_value',
                'floor_area_unit_value',
                'floor_area_was_backfilled',
                'floor_area_unit_was_backfilled',
            ],
            DB::table('properties')
                ->selectRaw(
                    'id,
                    CASE WHEN area IS NOT NULL AND floor_area IS NULL THEN area END,
                    CASE WHEN area_unit IS NOT NULL AND floor_area_unit IS NULL THEN area_unit END,
                    area IS NOT NULL AND floor_area IS NULL,
                    area_unit IS NOT NULL AND floor_area_unit IS NULL'
                )
                ->whereRaw('(area IS NOT NULL AND floor_area IS NULL) OR (area_unit IS NOT NULL AND floor_area_unit IS NULL)')
        );

        DB::table('properties')
            ->whereNotNull('area')
            ->whereNull('floor_area')
            ->update(['floor_area' => DB::raw('area')]);

        DB::table('properties')
            ->whereNotNull('area_unit')
            ->whereNull('floor_area_unit')
            ->update(['floor_area_unit' => DB::raw('area_unit')]);
    }

    public function down(): void
    {
        DB::statement(
            'UPDATE properties AS p
            INNER JOIN ' . self::BACKFILL_TRACKING_TABLE . ' AS b ON b.property_id = p.id
            SET p.floor_area = NULL
            WHERE b.floor_area_was_backfilled = 1
                AND p.floor_area = b.floor_area_value'
        );

        DB::statement(
            'UPDATE properties AS p
            INNER JOIN ' . self::BACKFILL_TRACKING_TABLE . ' AS b ON b.property_id = p.id
            SET p.floor_area_unit = NULL
            WHERE b.floor_area_unit_was_backfilled = 1
                AND p.floor_area_unit = b.floor_area_unit_value'
        );

        Schema::dropIfExists(self::BACKFILL_TRACKING_TABLE);
    }
};
