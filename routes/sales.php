<?php

use App\Http\Controllers\Pos\PosController;
use App\Http\Controllers\Sales\SalesController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->group(function () {
    // POS Directo (solo roles que pueden vender directamente)
    Route::middleware('role:owner,admin,seller')->group(function () {
        Route::get('pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('pos/search/products', [PosController::class, 'searchProducts'])->name('pos.search.products');
        Route::get('pos/search/customers', [PosController::class, 'searchCustomers'])->name('pos.search.customers');
        Route::post('pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
    });

    // Historial y detalle de ventas (todos los autenticados de la empresa pueden ver)
    Route::get('sales', [SalesController::class, 'index'])->name('sales.index');
    Route::get('sales/{sale}', [SalesController::class, 'show'])->name('sales.show');
    Route::get('sales/{sale}/pdf', [SalesController::class, 'pdf'])->name('sales.pdf');
});
