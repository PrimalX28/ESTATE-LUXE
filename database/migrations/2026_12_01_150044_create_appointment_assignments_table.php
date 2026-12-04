<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_assignments', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('assigned_by');
            $table->dateTime('assigned_at');
            $table->dateTime('unassigned_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('active_appointment_id')->nullable()->virtualAs('CASE
		WHEN `unassigned_at` IS NULL THEN `appointment_id`
		ELSE NULL
	  END');
            $table->primary(['id']);
            $table->unique(['active_appointment_id'], 'appointment_assignments_active_appointment_id_unique');
            $table->index(['appointment_id', 'unassigned_at'], 'appointment_assignments_appointment_id_unassigned_at_index');
            $table->index(['agent_id', 'unassigned_at'], 'appointment_assignments_agent_id_unassigned_at_index');
            $table->index(['assigned_by', 'assigned_at'], 'appointment_assignments_assigned_by_assigned_at_index');
            $table->foreign('agent_id', 'appointment_assignments_agent_id_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('appointment_id', 'appointment_assignments_appointment_id_foreign')->references('id')->on('appointments')->onDelete('restrict');
            $table->foreign('assigned_by', 'appointment_assignments_assigned_by_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_assignments');
    }
};
