<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agency_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->default(1);
            $table->string('agency_name', 255);
            $table->string('email', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedBigInteger('address_id');
            $table->string('currency', 10)->default('MMK');
            $table->string('timezone', 100)->default('Asia/Yangon');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['address_id'], 'agency_settings_address_id_index');
            $table->foreign('address_id', 'agency_settings_address_id_foreign')->references('id')->on('addresses')->onDelete('restrict');
        });

        DB::statement(<<<'SQL'
ALTER TABLE `agency_settings`
    ADD CONSTRAINT `agency_settings_singleton_check` CHECK (`id` = 1)
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_settings');
    }
};
