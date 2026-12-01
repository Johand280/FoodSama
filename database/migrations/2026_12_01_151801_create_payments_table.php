<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 120)->unique();
            $table->string('gateway', 30);
            $table->string('method', 30)->default('pse');
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('COP');
            $table->string('status', 30)->default('pending');
            $table->string('external_transaction_id', 120)->nullable();
            $table->string('pse_bank_code', 20)->nullable();
            $table->string('pse_bank_name', 120)->nullable();
            $table->string('pse_person_type', 20)->nullable();
            $table->string('pse_document_type', 10)->nullable();
            $table->string('pse_document_number', 30)->nullable();
            $table->string('payer_email')->nullable();
            $table->text('checkout_url')->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'order_id']);
            $table->index(['business_id', 'status', 'created_at']);
            $table->index('external_transaction_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
