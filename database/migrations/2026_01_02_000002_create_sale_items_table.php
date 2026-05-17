<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();

            // Snapshot del producto al momento de la venta (sobrevive a deletes/edits)
            $table->string('product_code')->comment('external_code snapshot');
            $table->string('product_name');

            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('unit_cost', 14, 2)->default(0)->comment('Snapshot del costo para márgenes');
            $table->decimal('line_discount', 14, 2)->default(0);
            $table->decimal('line_subtotal', 14, 2)->comment('quantity * unit_price - line_discount');
            $table->decimal('line_tax', 14, 2)->default(0)->comment('ITBIS de la línea');
            $table->decimal('line_total', 14, 2)->comment('line_subtotal + line_tax');

            $table->decimal('tax_rate', 5, 2)->default(0)->comment('% ITBIS aplicado');

            $table->timestamps();

            $table->index(['tenant_id', 'sale_id']);
            $table->index(['tenant_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
