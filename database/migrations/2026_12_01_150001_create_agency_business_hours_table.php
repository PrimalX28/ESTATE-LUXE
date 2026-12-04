<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agency_business_hours', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedTinyInteger('day_of_week');
            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();
            $table->boolean('is_closed')->default('0');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['day_of_week'], 'agency_business_hours_day_unique');
        });

        DB::statement(<<<'SQL'
ALTER TABLE `agency_business_hours`
    ADD CONSTRAINT `agency_business_hours_day_check` CHECK (`day_of_week` BETWEEN 1 AND 7),
    ADD CONSTRAINT `agency_business_hours_time_check` CHECK ((`is_closed` = 1 AND `opening_time` IS NULL AND `closing_time` IS NULL)
      OR
      (`is_closed` = 0 AND `opening_time` IS NOT NULL
       AND `closing_time` IS NOT NULL
       AND `opening_time` < `closing_time`))
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_business_hours');
    }
};
