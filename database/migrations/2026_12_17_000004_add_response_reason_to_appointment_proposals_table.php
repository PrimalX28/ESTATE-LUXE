<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_proposals', function (Blueprint $table): void {
            $table->text('response_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_proposals', function (Blueprint $table): void {
            $table->dropColumn('response_reason');
        });
    }
};
