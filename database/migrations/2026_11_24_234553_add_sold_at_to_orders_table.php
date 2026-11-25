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
        Schema::table('orders', function (Blueprint $table): void {
            // Momento en que el pedido cumple ambas condiciones: entregado y pagado.
            // Es la fecha de reconocimiento de la venta para el reporte de rentabilidad.
            $table->timestamp('sold_at')->nullable()->after('paid_at');
            $table->index(['business_id', 'sold_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'sold_at']);
            $table->dropColumn('sold_at');
        });
    }
};
