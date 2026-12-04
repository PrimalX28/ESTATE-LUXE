<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_assignments', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('assigned_by');
            $table->dateTime('assigned_at');
            $table->dateTime('unassigned_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('active_property_id')->nullable()->virtualAs('(case when (`unassigned_at` is null) then `property_id` else NULL end)');
            $table->primary(['id']);
            $table->unique(['active_property_id'], 'property_assignments_active_property_id_unique');
            $table->index(['property_id', 'unassigned_at'], 'property_assignments_property_id_unassigned_at_index');
            $table->index(['agent_id', 'unassigned_at'], 'property_assignments_agent_id_unassigned_at_index');
            $table->index(['assigned_by', 'assigned_at'], 'property_assignments_assigned_by_assigned_at_index');
            $table->foreign('agent_id', 'property_assignments_agent_id_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('assigned_by', 'property_assignments_assigned_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('property_id', 'property_assignments_property_id_foreign')->references('id')->on('properties')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_assignments');
    }
};
