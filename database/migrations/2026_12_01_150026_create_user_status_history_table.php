<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_status_history', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->boolean('old_status')->nullable();
            $table->boolean('new_status');
            $table->string('change_source', 30)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->primary(['id']);
            $table->index(['user_id', 'created_at'], 'user_status_history_user_id_created_at_index');
            $table->index(['changed_by', 'created_at'], 'user_status_history_changed_by_created_at_index');
            $table->foreign('changed_by', 'user_status_history_changed_by_foreign')->references('id')->on('users')->onDelete('set null');
            $table->foreign('user_id', 'user_status_history_user_id_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_status_history');
    }
};
