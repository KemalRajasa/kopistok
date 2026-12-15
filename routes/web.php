<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Admin + staff record movements.
    Route::middleware('role:admin,staff')->group(function () {
        Route::resource('stock-ins', StockInController::class)->only(['create', 'store']);
        Route::resource('stock-outs', StockOutController::class)->only(['create', 'store']);
    });

    // Admin only: master data changes, and deleting movements (which reverses stock).
    Route::middleware('role:admin')->group(function () {
        Route::resource('stock-ins', StockInController::class)->only(['destroy']);
        Route::resource('stock-outs', StockOutController::class)->only(['destroy']);
        Route::resource('categories', CategoryController::class)->except(['index', 'show']);
        Route::resource('suppliers', SupplierController::class)->except(['index', 'show']);
        Route::resource('items', ItemController::class)->except(['index', 'show']);
        Route::resource('users', UserController::class)->except(['show']);
    });

    // Every logged-in role can browse.
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('stock-ins', [StockInController::class, 'index'])->name('stock-ins.index');
    Route::get('stock-outs', [StockOutController::class, 'index'])->name('stock-outs.index');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('items', [ItemController::class, 'index'])->name('items.index');
});
