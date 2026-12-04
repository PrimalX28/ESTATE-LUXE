<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_approval_history', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('reviewed_by');
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['id']);
            $table->index(['property_id', 'created_at'], 'property_approval_history_property_id_created_at_index');
            $table->index(['reviewed_by', 'created_at'], 'property_approval_history_reviewed_by_created_at_index');
            $table->foreign('property_id', 'property_approval_history_property_id_foreign')->references('id')->on('properties')->onDelete('restrict');
            $table->foreign('reviewed_by', 'property_approval_history_reviewed_by_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_approval_history');
    }
};
