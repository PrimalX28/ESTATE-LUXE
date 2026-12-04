<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('state_region_id');
            $table->string('name', 150);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['state_region_id', 'name'], 'districts_state_region_id_name_unique');
            $table->foreign('state_region_id', 'districts_state_region_id_foreign')->references('id')->on('state_regions')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
