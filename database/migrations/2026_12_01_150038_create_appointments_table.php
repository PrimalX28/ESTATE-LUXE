<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('inquiry_id');
            $table->string('appointment_type', 30);
            $table->dateTime('scheduled_at')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('location', 255)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['inquiry_id', 'created_at'], 'appointments_inquiry_id_created_at_index');
            $table->index(['status', 'scheduled_at'], 'appointments_status_scheduled_at_index');
            $table->index(['created_by', 'created_at'], 'appointments_created_by_created_at_index');
            $table->foreign('created_by', 'appointments_created_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('inquiry_id', 'appointments_inquiry_id_foreign')->references('id')->on('inquiries')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
