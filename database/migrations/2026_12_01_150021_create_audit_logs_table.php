<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 50);
            $table->string('auditable_type', 100);
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['id']);
            $table->index(['user_id', 'created_at'], 'audit_logs_user_id_created_at_index');
            $table->index(['auditable_type', 'auditable_id', 'created_at'], 'audit_logs_auditable_type_auditable_id_created_at_index');
            $table->index(['action', 'created_at'], 'audit_logs_action_created_at_index');
            $table->foreign('user_id', 'audit_logs_user_id_foreign')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
