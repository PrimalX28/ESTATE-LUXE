<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropForeign('appointments_inquiry_id_foreign');
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->unsignedBigInteger('inquiry_id')->nullable()->change();
            $table->unsignedBigInteger('customer_id')->nullable()->after('inquiry_id');
            $table->unsignedBigInteger('property_id')->nullable()->after('customer_id');
        });

        // Backfill standalone identity columns from the legacy inquiry linkage.
        DB::statement('
            UPDATE appointments AS a
            INNER JOIN inquiries AS i ON a.inquiry_id = i.id
            LEFT JOIN property_listings AS pl ON i.property_listing_id = pl.id
            SET a.customer_id = i.customer_id,
                a.property_id = pl.property_id
            WHERE a.customer_id IS NULL
        ');

        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreign('inquiry_id', 'appointments_inquiry_id_foreign')
                ->references('id')->on('inquiries')->onDelete('restrict');
            $table->foreign('customer_id', 'appointments_customer_id_foreign')
                ->references('id')->on('users')->onDelete('restrict');
            $table->foreign('property_id', 'appointments_property_id_foreign')
                ->references('id')->on('properties')->onDelete('restrict');
            $table->index(['customer_id', 'created_at'], 'appointments_customer_id_created_at_index');
            $table->index(['property_id', 'created_at'], 'appointments_property_id_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropForeign('appointments_customer_id_foreign');
            $table->dropForeign('appointments_property_id_foreign');
            $table->dropForeign('appointments_inquiry_id_foreign');
            $table->dropIndex('appointments_customer_id_created_at_index');
            $table->dropIndex('appointments_property_id_created_at_index');
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn(['customer_id', 'property_id']);
            $table->unsignedBigInteger('inquiry_id')->change();
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreign('inquiry_id', 'appointments_inquiry_id_foreign')
                ->references('id')->on('inquiries')->onDelete('restrict');
        });
    }
};
