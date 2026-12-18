<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\IngredientController;
use App\Http\Controllers\Owner\MenuController;
use App\Http\Controllers\Owner\SalesReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect(auth()->user()->homeRoute())
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/ingredients/export', [IngredientController::class, 'export'])->name('ingredients.export');
        Route::post('/ingredients/{ingredient}/movements', [IngredientController::class, 'storeMovement'])
            ->name('ingredients.movements.store');
        Route::resource('ingredients', IngredientController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('menus', MenuController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/sales-reports/export', [SalesReportController::class, 'export'])->name('sales-reports.export');
        Route::get('/sales-reports', [SalesReportController::class, 'index'])->name('sales-reports.index');
    });

    Route::middleware('role:kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/dashboard', fn () => view('kasir.dashboard'))->name('dashboard');
    });
});