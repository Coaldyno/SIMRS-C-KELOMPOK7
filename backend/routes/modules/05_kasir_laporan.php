<?php

use App\Http\Controllers\BillingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir'])->prefix('billing')->name('billing.')->group(function () {
    Route::get('/', [BillingController::class, 'index'])->name('index');
    Route::get('/reports', [BillingController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [BillingController::class, 'exportCsv'])->name('reports.export');
    Route::patch('/registration-fee/{registration}', [BillingController::class, 'markRegistrationFeePaid'])->name('registration-fee.pay');
    Route::get('/{registration}', [BillingController::class, 'show'])->name('show');
    Route::post('/{registration}/pay', [BillingController::class, 'processPayment'])->name('pay');
    Route::post('/{registration}/verify-claim', [BillingController::class, 'verifyBpjsClaim'])->name('verify-claim');
    Route::get('/{registration}/print', [BillingController::class, 'printInvoice'])->name('print');
});
