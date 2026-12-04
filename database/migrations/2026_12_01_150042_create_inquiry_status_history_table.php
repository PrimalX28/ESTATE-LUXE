<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiry_status_history', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('inquiry_id');
            $table->unsignedBigInteger('changed_by');
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['id']);
            $table->index(['inquiry_id', 'created_at'], 'inquiry_status_history_inquiry_id_created_at_index');
            $table->index(['changed_by', 'created_at'], 'inquiry_status_history_changed_by_created_at_index');
            $table->foreign('changed_by', 'inquiry_status_history_changed_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('inquiry_id', 'inquiry_status_history_inquiry_id_foreign')->references('id')->on('inquiries')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_status_history');
    }
};
