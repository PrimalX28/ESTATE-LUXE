<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_proposals', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('proposed_by');
            $table->dateTime('proposed_datetime');
            $table->text('message')->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['appointment_id', 'created_at'], 'appointment_proposals_appointment_id_created_at_index');
            $table->index(['proposed_by', 'created_at'], 'appointment_proposals_proposed_by_created_at_index');
            $table->index(['appointment_id', 'status'], 'appointment_proposals_appointment_id_status_index');
            $table->foreign('appointment_id', 'appointment_proposals_appointment_id_foreign')->references('id')->on('appointments')->onDelete('restrict');
            $table->foreign('proposed_by', 'appointment_proposals_proposed_by_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_proposals');
    }
};
