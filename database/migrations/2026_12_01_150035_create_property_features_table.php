<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_features', function (Blueprint $table): void {
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('feature_id');
            $table->primary(['property_id', 'feature_id']);
            $table->index(['feature_id', 'property_id'], 'property_features_feature_id_property_id_index');
            $table->foreign('feature_id', 'property_features_feature_id_foreign')->references('id')->on('features')->onDelete('cascade');
            $table->foreign('property_id', 'property_features_property_id_foreign')->references('id')->on('properties')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_features');
    }
};
