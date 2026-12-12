<?php

use App\Http\Controllers\PharmacyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:farmasi'])->prefix('pharmacy')->name('pharmacy.')->group(function () {
    Route::get('/', [PharmacyController::class, 'index'])->name('index');
    Route::get('/stock', [PharmacyController::class, 'stock'])->name('stock');
    Route::post('/stock/{medicine}/restock', [PharmacyController::class, 'restock'])->name('stock.restock');
    Route::post('/stock/{medicine}/correct', [PharmacyController::class, 'correctStock'])->name('stock.correct');
    Route::get('/history', [PharmacyController::class, 'history'])->name('history');
    Route::get('/{prescription}', [PharmacyController::class, 'show'])->name('show');
    Route::post('/{prescription}/dispense', [PharmacyController::class, 'dispense'])->name('dispense');
    Route::get('/{prescription}/label', [PharmacyController::class, 'printLabel'])->name('label');
    Route::get('/{prescription}/receipt', [PharmacyController::class, 'printReceipt'])->name('receipt');
});
