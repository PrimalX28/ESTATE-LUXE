<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('property_id');
            $table->timestamp('created_at')->nullable();
            $table->primary(['id']);
            $table->unique(['user_id', 'property_id'], 'favorites_user_id_property_id_unique');
            $table->index(['user_id', 'created_at'], 'favorites_user_id_created_at_index');
            $table->index(['property_id', 'user_id'], 'favorites_property_id_user_id_index');
            $table->foreign('property_id', 'favorites_property_id_foreign')->references('id')->on('properties')->onDelete('restrict');
            $table->foreign('user_id', 'favorites_user_id_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
