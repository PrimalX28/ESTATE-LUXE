<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->string('mediable_type', 255);
            $table->unsignedBigInteger('mediable_id');
            $table->string('collection_name', 50)->default('default');
            $table->string('disk', 50)->default('public');
            $table->string('file_path', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('alt_text', 255)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->boolean('is_primary')->default('0');
            $table->tinyInteger('primary_slot')->nullable()->virtualAs('CASE
        WHEN `is_primary` = 1 THEN 1
        ELSE NULL
      END');
            $table->unsignedInteger('sort_order')->default('0');
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['mediable_type', 'mediable_id'], 'media_mediable_type_mediable_id_index');
            $table->index(['uploaded_by'], 'media_uploaded_by_foreign');
            $table->unique(['mediable_type', 'mediable_id', 'collection_name', 'primary_slot'], 'media_one_primary_per_owner_collection_unique');
            $table->foreign('uploaded_by', 'media_uploaded_by_foreign')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
