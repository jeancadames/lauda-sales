<?php

use App\Http\Controllers\CustomInventoryRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Imports\ImportController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\Public\PublicController;
use Illuminate\Support\Facades\Route;

// === Páginas públicas (sin auth) ===
Route::get('/', [PublicController::class, 'landing'])->name('home');
Route::get('/status', [PublicController::class, 'status'])->name('public.status');
Route::get('/privacy', [PublicController::class, 'privacy'])->name('public.privacy');
Route::get('/terms', [PublicController::class, 'terms'])->name('public.terms');
Route::get('/docs', [PublicController::class, 'docs'])->name('public.docs');

// === App autenticada ===
Route::middleware(['auth', 'tenant'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
    Route::post('/onboarding/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');
    Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('imports')->name('imports.')->group(function () {
        Route::get('/', [ImportController::class, 'index'])->name('index');
        Route::get('/template/{type}', [ImportController::class, 'downloadTemplate'])->name('template');
        Route::post('/upload/{type}', [ImportController::class, 'upload'])->name('upload');
    });

    Route::get('/contact/custom-inventory', [CustomInventoryRequestController::class, 'create'])->name('contact.custom-inventory');
    Route::post('/contact/custom-inventory', [CustomInventoryRequestController::class, 'store']);
});

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
require __DIR__.'/catalog.php';
require __DIR__.'/sales.php';
require __DIR__.'/counter.php';
