<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lookup_values', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('category_id');
            $table->string('value', 100);
            $table->string('label', 150);
            $table->text('description')->nullable();
            $table->integer('sort_order')->default('0');
            $table->boolean('is_active')->default('1');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['category_id', 'value'], 'lookup_values_category_id_value_unique');
            $table->index(['category_id', 'sort_order'], 'lookup_values_category_id_sort_order_index');
            $table->foreign('category_id', 'lookup_values_category_id_foreign')->references('id')->on('lookup_categories')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lookup_values');
    }
};
