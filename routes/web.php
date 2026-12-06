<?php

use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\TransactionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    if (Auth::check()) {
        return redirect()->route('pos');
    }

    return Inertia::render('auth/Login', [
        'canResetPassword' => Route::has('password.request'),
        'status' => $request->session()->get('status'),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('pos', [PosController::class, 'index'])->name('pos');
    Route::post('pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');

    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::put('inventory/{medicine}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::patch('inventory/{medicine}/stock', [InventoryController::class, 'adjustStock'])->name('inventory.stock');
    Route::post('inventory/{medicine}/batches', [InventoryController::class, 'storeBatch'])->name('inventory.batches.store');
    Route::patch('inventory/{medicine}/batches/{batch}', [InventoryController::class, 'updateBatch'])->name('inventory.batches.update');
    Route::delete('inventory/{medicine}/batches/{batch}', [InventoryController::class, 'destroyBatch'])->name('inventory.batches.destroy');
    Route::delete('inventory/{medicine}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

    Route::get('dashboard', function () {
        return redirect()->route('pos');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
