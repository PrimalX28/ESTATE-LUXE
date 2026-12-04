<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('deal_id');
            $table->string('contract_number', 100);
            $table->string('contract_type', 30);
            $table->string('document_path', 255)->nullable();
            $table->string('status', 30)->default('draft');
            $table->integer('version_number')->default('1');
            $table->unsignedBigInteger('amends_contract_id')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->dateTime('signed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['deal_id', 'version_number'], 'contracts_deal_id_version_number_unique');
            $table->unique(['contract_number'], 'contracts_contract_number_unique');
            $table->index(['amends_contract_id'], 'contracts_amends_contract_id_index');
            $table->index(['status'], 'contracts_status_index');
            $table->index(['contract_type'], 'contracts_contract_type_index');
            $table->unique(['id', 'deal_id'], 'contracts_id_deal_id_unique');
            $table->foreign(['amends_contract_id', 'deal_id'], 'contracts_amends_contract_same_deal_foreign')->references(['id', 'deal_id'])->on('contracts')->onDelete('restrict');
            $table->foreign('deal_id', 'contracts_deal_id_foreign')->references('id')->on('deals')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
