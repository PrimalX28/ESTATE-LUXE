<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table): void {
            $table->unsignedBigInteger('id', true);
            $table->string('code', 100);
            $table->string('title', 255);
            $table->text('body');
            $table->string('channel', 30)->default('in_app');
            $table->boolean('is_active')->default('1');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['id']);
            $table->unique(['code'], 'message_templates_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
    }
};
