<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Normalize legacy statuses to the new appointment flow.
        DB::table('appointments')->where('status', 'pending')->update(['status' => 'requested']);

        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('status', 30)->default('requested')->change();
        });
    }

    public function down(): void
    {
        DB::table('appointments')->whereIn('status', ['requested', 'assigned', 'pending_confirmation', 'in_progress', 'no_show'])->update(['status' => 'pending']);

        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('status', 30)->default('pending')->change();
        });
    }
};
