<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_proposals', function (Blueprint $table): void {
            $table->string('direction', 20)->default('agent');
        });
    }

    public function down(): void
    {
        if (DB::table('appointment_proposals')->where('direction', 'customer')->exists()) {
            throw new \RuntimeException(
                'Cannot remove proposal direction while Customer rescheduling requests exist.'
            );
        }

        Schema::table('appointment_proposals', function (Blueprint $table): void {
            $table->dropColumn('direction');
        });
    }
};
