<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_commissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('deal_id');
            $table->unsignedBigInteger('agent_id');
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('commission_amount', 15, 2);
            $table->decimal('commission_base_amount', 15, 2);
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->string('status', 30)->default('pending');
            $table->dateTime('calculated_at');
            $table->dateTime('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['deal_id'], 'agent_commissions_deal_id_unique');
            $table->index(['approved_by'], 'agent_commissions_approved_by_foreign');
            $table->index(['agent_id', 'status'], 'agent_commissions_agent_id_status_index');
            $table->index(['status', 'calculated_at'], 'agent_commissions_status_calculated_at_index');
            $table->foreign('agent_id', 'agent_commissions_agent_id_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('approved_by', 'agent_commissions_approved_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('paid_by', 'agent_commissions_paid_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('deal_id', 'agent_commissions_deal_id_foreign')->references('id')->on('deals')->onDelete('restrict');
        });

        DB::statement(<<<'SQL'
ALTER TABLE `agent_commissions`
    ADD CONSTRAINT `agent_commissions_rate_check` CHECK (`commission_rate` BETWEEN 0 AND 100),
    ADD CONSTRAINT `agent_commissions_amount_check` CHECK (`commission_amount` >= 0),
    ADD CONSTRAINT `agent_commissions_base_amount_check` CHECK (`commission_base_amount` > 0)
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_commissions');
    }
};
