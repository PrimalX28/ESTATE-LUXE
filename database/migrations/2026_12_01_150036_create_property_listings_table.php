<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_listings', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('property_id');
            $table->string('purpose', 30);
            $table->decimal('price', 15, 2);
            $table->string('currency', 10)->default('MMK');
            $table->string('listing_status', 30)->default('available');
            $table->dateTime('published_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['property_id', 'purpose'], 'property_listings_property_id_purpose_unique');
            $table->index(['listing_status', 'published_at'], 'property_listings_listing_status_published_at_index');
            $table->foreign('property_id', 'property_listings_property_id_foreign')->references('id')->on('properties')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_listings');
    }
};
