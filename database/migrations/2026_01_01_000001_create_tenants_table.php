<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('business_name');
            $table->string('legal_name')->nullable();
            $table->string('tax_id')->nullable()->index()->comment('RNC / RFC / NIT según país');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 2)->default('DO');
            $table->string('currency', 3)->default('DOP');
            $table->decimal('tax_rate', 5, 2)->default(18.00)->comment('ITBIS/IVA por defecto');
            $table->string('billing_mode')->default('direct')->comment('direct | counter');
            $table->string('invoice_template')->default('standard')->comment('standard | supermarket');
            $table->string('logo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('onboarded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
