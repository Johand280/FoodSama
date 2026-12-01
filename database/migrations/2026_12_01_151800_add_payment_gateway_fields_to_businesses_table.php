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
        Schema::table('businesses', function (Blueprint $table): void {
            $table->string('payment_gateway', 30)->default('sandbox')->after('receipt_counter');
            $table->boolean('pse_enabled')->default(true)->after('payment_gateway');
            $table->string('payment_public_key')->nullable()->after('pse_enabled');
            $table->text('payment_integrity_secret')->nullable()->after('payment_public_key');
            $table->text('payment_events_secret')->nullable()->after('payment_integrity_secret');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropColumn([
                'payment_gateway',
                'pse_enabled',
                'payment_public_key',
                'payment_integrity_secret',
                'payment_events_secret',
            ]);
        });
    }
};
