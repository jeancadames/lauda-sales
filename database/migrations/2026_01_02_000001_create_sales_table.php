<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->comment('Vendedor que registró la venta');
            $table->foreignId('cashier_id')->nullable()->constrained('users')->comment('Cajero que cobró (mostrador→caja). En POS directo = user_id');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();

            // Numeración de factura
            $table->string('invoice_number')->index()->comment('Ej: A001-00000001');

            // Cliente en texto (para "Consumidor Final" o cuando se elimina el customer)
            $table->string('customer_name')->default('Consumidor Final');
            $table->string('customer_tax_id')->nullable();

            // Modo de venta y estado
            $table->string('mode')->default('direct')->comment('direct | counter');
            $table->string('status')->default('draft')->comment('draft | pending_payment | paid | cancelled');

            // Totales (en moneda del tenant)
            $table->decimal('subtotal', 14, 2)->default(0)->comment('Suma de líneas sin ITBIS');
            $table->decimal('discount_total', 14, 2)->default(0)->comment('Suma de descuentos por línea');
            $table->decimal('tax_total', 14, 2)->default(0)->comment('ITBIS calculado');
            $table->decimal('total', 14, 2)->default(0)->comment('subtotal - discount + tax');

            // Pago
            $table->string('payment_method')->nullable()->comment('cash | card | transfer | mixed');
            $table->decimal('paid_cash', 14, 2)->default(0);
            $table->decimal('paid_card', 14, 2)->default(0);
            $table->decimal('paid_transfer', 14, 2)->default(0);
            $table->decimal('change_due', 14, 2)->default(0)->comment('Vuelto en efectivo');

            // Plantilla aplicada (snapshot del tenant al momento del cobro)
            $table->string('invoice_template')->default('standard');

            $table->text('notes')->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'invoice_number']);
            $table->index(['tenant_id', 'status', 'created_at']);
            $table->index(['tenant_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
