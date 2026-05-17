<?php

use App\Http\Controllers\Cashier\CashierController;
use App\Http\Controllers\Counter\CounterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->group(function () {
    // === Mostrador (clerk) ===
    Route::middleware('role:owner,admin,clerk')->group(function () {
        Route::get('counter', [CounterController::class, 'index'])->name('counter.index');
        Route::get('counter/orders', [CounterController::class, 'orders'])->name('counter.orders');
        Route::get('counter/search/products', [CounterController::class, 'searchProducts'])->name('counter.search.products');
        Route::get('counter/search/customers', [CounterController::class, 'searchCustomers'])->name('counter.search.customers');
        Route::post('counter', [CounterController::class, 'store'])->name('counter.store');
        Route::get('counter/{sale}/edit', [CounterController::class, 'edit'])->name('counter.edit');
        Route::patch('counter/{sale}', [CounterController::class, 'update'])->name('counter.update');
        Route::delete('counter/{sale}', [CounterController::class, 'destroy'])->name('counter.destroy');
    });

    // === Caja (cashier) ===
    Route::middleware('role:owner,admin,cashier')->group(function () {
        Route::get('cashier/queue', [CashierController::class, 'queue'])->name('cashier.queue');
        Route::get('cashier/pay/{sale}', [CashierController::class, 'pay'])->name('cashier.pay');
        Route::post('cashier/pay/{sale}', [CashierController::class, 'complete'])->name('cashier.complete');
    });
});
