<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('recorded_by');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->string('payment_type', 30);
            $table->string('payment_method', 30);
            $table->decimal('amount', 15, 2);
            $table->string('reference_number', 100)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('status', 30)->default('pending');
            $table->dateTime('refunded_at')->nullable();
            $table->text('refund_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['invoice_id', 'status'], 'payments_invoice_id_status_index');
            $table->index(['recorded_by', 'created_at'], 'payments_recorded_by_created_at_index');
            $table->index(['reviewed_by', 'reviewed_at'], 'payments_reviewed_by_reviewed_at_index');
            $table->index(['status', 'created_at'], 'payments_status_created_at_index');
            $table->foreign('invoice_id', 'payments_invoice_id_foreign')->references('id')->on('invoices')->onDelete('restrict');
            $table->foreign('recorded_by', 'payments_recorded_by_foreign')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('reviewed_by', 'payments_reviewed_by_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
