<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->decimal('agreed_amount', 15, 2)->nullable();
            $table->string('agreed_currency', 10)->nullable();
            $table->timestamp('customer_agreed_at')->nullable();
            $table->timestamp('agent_agreed_at')->nullable();
            $table->unsignedBigInteger('agent_agreed_assignment_id')->nullable();
            $table->index(
                'agent_agreed_assignment_id',
                'inquiries_agent_agreed_assignment_id_index'
            );
            $table->foreign(
                'agent_agreed_assignment_id',
                'inquiries_agent_agreed_assignment_id_foreign'
            )->references('id')
                ->on('inquiry_assignments')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropForeign('inquiries_agent_agreed_assignment_id_foreign');
            $table->dropIndex('inquiries_agent_agreed_assignment_id_index');
            $table->dropColumn([
                'agreed_amount',
                'agreed_currency',
                'customer_agreed_at',
                'agent_agreed_at',
                'agent_agreed_assignment_id',
            ]);
        });
    }
};
