<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiry_messages', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('inquiry_id');
            $table->unsignedBigInteger('sender_id');
            $table->text('message');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->index(['inquiry_id', 'created_at'], 'inquiry_messages_inquiry_id_created_at_index');
            $table->index(['sender_id', 'created_at'], 'inquiry_messages_sender_id_created_at_index');
            $table->foreign('inquiry_id', 'inquiry_messages_inquiry_id_foreign')->references('id')->on('inquiries')->onDelete('restrict');
            $table->foreign('sender_id', 'inquiry_messages_sender_id_foreign')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_messages');
    }
};
