<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lookup_categories', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->string('code', 100);
            $table->string('label', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default('1');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['code'], 'lookup_categories_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lookup_categories');
    }
};
