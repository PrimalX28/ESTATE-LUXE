<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_signatures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('signer_id')->constrained('users')->restrictOnDelete();
            $table->string('signer_role');
            $table->timestamp('signed_at');
            $table->timestamps();
            $table->unique(
                ['contract_id', 'signer_id', 'signer_role'],
                'contract_signatures_contract_signer_role_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_signatures');
    }
};
