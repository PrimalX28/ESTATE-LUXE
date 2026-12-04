<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('ward_id');
            $table->string('block', 100)->nullable();
            $table->string('building_name', 150)->nullable();
            $table->string('house_number', 50)->nullable();
            $table->string('street_name', 150)->nullable();
            $table->string('unit', 50)->nullable();
            $table->string('address_line', 255)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['ward_id'], 'addresses_ward_id_index');
            $table->index(['postal_code'], 'addresses_postal_code_index');
            $table->foreign('ward_id', 'addresses_ward_id_foreign')->references('id')->on('wards')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
