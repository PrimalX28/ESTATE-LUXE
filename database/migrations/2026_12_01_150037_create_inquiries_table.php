<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('property_listing_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('subject', 255)->nullable();
            $table->string('status', 30)->default('new');
            $table->string('source', 50)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['property_listing_id', 'created_at'], 'inquiries_property_listing_id_created_at_index');
            $table->index(['customer_id', 'created_at'], 'inquiries_customer_id_created_at_index');
            $table->index(['status', 'created_at'], 'inquiries_status_created_at_index');
            $table->foreign('customer_id', 'inquiries_customer_id_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('property_listing_id', 'inquiries_property_listing_id_foreign')->references('id')->on('property_listings')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
