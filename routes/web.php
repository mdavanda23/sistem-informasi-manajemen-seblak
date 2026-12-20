<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Owner\CashierController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\IngredientController;
use App\Http\Controllers\Owner\MenuController;
use App\Http\Controllers\Owner\PembelianController;
use App\Http\Controllers\Owner\SalesReportController;
use App\Http\Controllers\Owner\StokOpnameController;
use App\Http\Controllers\Owner\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect(auth()->user()->homeRoute())
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // OWNER
    Route::middleware('role:owner')
        ->prefix('owner')
        ->name('owner.')
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

            Route::resource('menus', MenuController::class)
                ->only(['index', 'store', 'update', 'destroy']);

            // BAHAN BAKU
            Route::get('/ingredients/export', [IngredientController::class, 'export'])
                ->name('ingredients.export');
            Route::post('/ingredients/{ingredient}/movements', [IngredientController::class, 'storeMovement'])
                ->name('ingredients.movements.store');
            Route::resource('ingredients', IngredientController::class)
                ->only(['index', 'store', 'update', 'destroy']);

            // PEMBELIAN STOK
            Route::prefix('pembelian-stok')
                ->name('pembelian_stok.')
                ->controller(PembelianController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{purchase}/edit', 'edit')->name('edit');
                    Route::put('/{purchase}', 'update')->name('update');
                    Route::post('/{purchase}/receive', 'receive')->name('receive');
                    Route::patch('/{purchase}/cancel', 'cancel')->name('cancel');
                });

            // STOK OPNAME
            Route::prefix('stok-opname')
                ->name('stok_opname.')
                ->controller(StokOpnameController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/riwayat', 'history')->name('history');
                    Route::post('/complete', 'complete')->name('complete');
                });

            // LAPORAN PENJUALAN
            Route::get('/sales-reports/export', [SalesReportController::class, 'export'])
                ->name('sales-reports.export');
            Route::get('/sales-reports', [SalesReportController::class, 'index'])
                ->name('sales-reports.index');

            // RIWAYAT TRANSAKSI
            Route::prefix('transactions')
                ->name('transactions.')
                ->controller(TransactionController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/export', 'export')->name('export');
                    Route::get('/{transaction}', 'show')->name('show');
                });

            // MANAJEMEN KASIR
            Route::prefix('cashiers')
                ->name('cashiers.')
                ->controller(CashierController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::put('/{cashier}', 'update')->name('update');
                    Route::patch('/{cashier}/password', 'resetPassword')->name('password');
                    Route::patch('/{cashier}/toggle-status', 'toggleStatus')->name('toggle-status');
                    Route::delete('/{cashier}', 'destroy')->name('destroy');
                });
        });

    // KASIR
    Route::middleware('role:kasir')
        ->prefix('kasir')
        ->name('kasir.')
        ->group(function () {
            Route::get('/dashboard', [KasirDashboardController::class, 'index'])
                ->name('dashboard');

            Route::prefix('transactions')
                ->name('transactions.')
                ->controller(TransactionController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/{transaction}', 'show')->name('show');
                });
        });
});