<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_owners', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->string('name', 255);
            $table->string('phone', 20)->nullable();
            $table->string('email', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['phone'], 'property_owners_phone_index');
            $table->index(['email'], 'property_owners_email_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_owners');
    }
};
