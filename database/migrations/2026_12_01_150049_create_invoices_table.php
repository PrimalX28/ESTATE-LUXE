<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('deal_id');
            $table->string('invoice_number', 50);
            $table->string('currency', 10)->default('MMK');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('total_amount', 15, 2);
            $table->string('status', 30)->default('draft');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['deal_id'], 'invoices_deal_id_unique');
            $table->unique(['invoice_number'], 'invoices_invoice_number_unique');
            $table->index(['status', 'due_date'], 'invoices_status_due_date_index');
            $table->index(['created_by', 'created_at'], 'invoices_created_by_created_at_index');
            $table->index(['issued_by', 'issue_date'], 'invoices_issued_by_issue_date_index');
            $table->foreign('created_by', 'invoices_created_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('deal_id', 'invoices_deal_id_foreign')->references('id')->on('deals')->onDelete('restrict');
            $table->foreign('issued_by', 'invoices_issued_by_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
