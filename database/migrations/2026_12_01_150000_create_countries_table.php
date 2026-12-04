<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->string('name', 100);
            $table->char('iso_code', 2)->nullable();
            $table->string('phone_code', 10)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['name'], 'countries_name_unique');
            $table->unique(['iso_code'], 'countries_iso_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
