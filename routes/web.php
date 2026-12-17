<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\MenuController;
use App\Http\Controllers\Owner\PembelianController;
use App\Http\Controllers\Owner\StokOpnameController;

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

            // PEMBELIAN STOK
            Route::prefix('pembelian-stok')
                ->name('pembelian_stok.')
                ->controller(PembelianController::class)
                ->group(function () {

                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');

                    Route::get('/{purchase}/edit', 'edit')
                        ->name('edit');

                    Route::put('/{purchase}', 'update')
                        ->name('update');

                    Route::post('/{purchase}/receive', 'receive')
                        ->name('receive');

                    Route::patch('/{purchase}/cancel', 'cancel')
                        ->name('cancel');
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
        });

    // KASIR
    Route::middleware('role:kasir')
        ->prefix('kasir')
        ->name('kasir.')
        ->group(function () {

            Route::get('/dashboard', fn () => view('kasir.dashboard'))
                ->name('dashboard');
        });
});