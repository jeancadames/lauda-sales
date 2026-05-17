<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();

            // Código interno: gestionado por la plataforma (ULID), único global.
            $table->ulid('internal_code')->unique();

            // Código externo: el SKU/barcode que maneja el usuario, único por tenant.
            $table->string('external_code');

            $table->string('name');
            $table->text('description')->nullable();

            $table->decimal('stock', 14, 3)->default(0)->comment('Existencia actual');
            $table->decimal('last_cost', 14, 2)->default(0)->comment('Último costo de adquisición');
            $table->decimal('price', 14, 2)->default(0)->comment('Precio de venta');

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'external_code']);
            $table->index(['tenant_id', 'name']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
