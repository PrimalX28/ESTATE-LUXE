<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('inquiry_id');
            $table->unsignedBigInteger('agent_id');
            $table->decimal('agreed_amount', 15, 2);
            $table->string('currency', 10)->default('MMK');
            $table->string('status', 30)->default('pending');
            $table->dateTime('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['inquiry_id'], 'deals_inquiry_id_unique');
            $table->index(['agent_id', 'status'], 'deals_agent_id_status_index');
            $table->index(['status', 'created_at'], 'deals_status_created_at_index');
            $table->foreign('agent_id', 'deals_agent_id_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('inquiry_id', 'deals_inquiry_id_foreign')->references('id')->on('inquiries')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
