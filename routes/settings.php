<?php

use App\Http\Controllers\Settings\CompanyController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->prefix('settings')->name('settings.')->group(function () {
    // Perfil personal
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Contraseña personal
    Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    // Empresa (solo owner/admin pueden modificar; ver solo ya lo controlamos en el controller)
    Route::get('company', [CompanyController::class, 'edit'])->name('company.edit');
    Route::middleware('role:owner,admin')->group(function () {
        Route::patch('company', [CompanyController::class, 'update'])->name('company.update');
    });

    // Usuarios
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
