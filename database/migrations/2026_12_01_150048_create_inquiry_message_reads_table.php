<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiry_message_reads', function (Blueprint $table): void {
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('user_id');
            $table->dateTime('read_at');
            $table->primary(['message_id', 'user_id']);
            $table->index(['user_id', 'message_id'], 'inquiry_message_reads_user_id_message_id_index');
            $table->foreign('message_id', 'inquiry_message_reads_message_id_foreign')->references('id')->on('inquiry_messages')->onDelete('cascade');
            $table->foreign('user_id', 'inquiry_message_reads_user_id_foreign')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_message_reads');
    }
};
