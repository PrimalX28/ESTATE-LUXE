<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->timestamp('started_at')->nullable()->after('scheduled_at');
            $table->string('cancellation_previous_status', 30)->nullable()->after('status');
            $table->text('cancellation_reason')->nullable()->after('cancellation_previous_status');
            $table->unsignedBigInteger('cancellation_requested_by')->nullable()->after('cancellation_reason');
            $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancellation_requested_by');
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            $table->foreign('cancellation_requested_by', 'appointments_cancellation_requested_by_foreign')
                ->references('id')->on('users')->onDelete('restrict');
            $table->foreign('cancelled_by', 'appointments_cancelled_by_foreign')
                ->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropForeign('appointments_cancellation_requested_by_foreign');
            $table->dropForeign('appointments_cancelled_by_foreign');
            $table->dropColumn([
                'started_at',
                'cancellation_previous_status',
                'cancellation_reason',
                'cancellation_requested_by',
                'cancelled_by',
                'cancelled_at',
            ]);
        });
    }
};
