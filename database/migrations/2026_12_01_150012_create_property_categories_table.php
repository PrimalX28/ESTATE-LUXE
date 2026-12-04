<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_categories', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default('1');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['name'], 'property_categories_name_unique');
            $table->unique(['slug'], 'property_categories_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_categories');
    }
};
