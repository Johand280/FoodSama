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
        Schema::create('payment_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gateway', 40);
            $table->string('event_id', 120)->nullable();
            $table->string('event_type', 80);
            $table->string('reference', 120)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->string('status', 30)->default('processed');
            $table->json('payload');
            $table->text('error_message')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['gateway', 'reference']);
            $table->index(['gateway', 'event_id']);
            $table->index(['business_id', 'received_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
    }
};
