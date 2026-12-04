<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_history', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('changed_by');
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->dateTime('previous_scheduled_at')->nullable();
            $table->dateTime('new_scheduled_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['id']);
            $table->index(['appointment_id', 'created_at'], 'appointment_history_appointment_id_created_at_index');
            $table->index(['changed_by', 'created_at'], 'appointment_history_changed_by_created_at_index');
            $table->foreign('appointment_id', 'appointment_history_appointment_id_foreign')->references('id')->on('appointments')->onDelete('restrict');
            $table->foreign('changed_by', 'appointment_history_changed_by_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_history');
    }
};
