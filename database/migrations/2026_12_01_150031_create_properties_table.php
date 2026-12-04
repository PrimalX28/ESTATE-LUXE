<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('created_by');
            $table->string('property_code', 30);
            $table->string('title', 255);
            $table->string('slug', 255);
            $table->text('description')->nullable();
            $table->decimal('area', 10, 2)->nullable();
            $table->string('area_unit', 20)->nullable();
            $table->unsignedInteger('bedrooms')->nullable();
            $table->decimal('bathrooms', 3, 1)->nullable();
            $table->unsignedInteger('garage_spaces')->default('0');
            $table->unsignedBigInteger('address_id');
            $table->string('approval_status', 30)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['property_code'], 'properties_property_code_unique');
            $table->unique(['slug'], 'properties_slug_unique');
            $table->index(['owner_id'], 'properties_owner_id_index');
            $table->index(['created_by'], 'properties_created_by_index');
            $table->index(['category_id'], 'properties_category_id_index');
            $table->index(['address_id'], 'properties_address_id_index');
            $table->index(['approval_status'], 'properties_approval_status_index');
            $table->foreign('category_id', 'properties_category_id_foreign')->references('id')->on('property_categories')->onDelete('restrict');
            $table->foreign('created_by', 'properties_created_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('owner_id', 'properties_owner_id_foreign')->references('id')->on('property_owners')->onDelete('restrict');
            $table->foreign('address_id', 'properties_address_id_foreign')->references('id')->on('addresses')->onDelete('restrict');
        });

        DB::statement(<<<'SQL'
ALTER TABLE `properties`
    ADD CONSTRAINT `properties_approval_status_check` CHECK (`approval_status` IN ('pending', 'approved', 'rejected')),
    ADD CONSTRAINT `properties_approved_reviewed_check` CHECK (`approval_status` <> 'approved'
    OR `reviewed_at` IS NOT NULL),
    ADD CONSTRAINT `properties_rejected_reason_check` CHECK (`approval_status` <> 'rejected'
    OR `rejection_reason` IS NOT NULL)
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
