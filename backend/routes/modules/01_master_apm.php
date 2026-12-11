<?php

use App\Http\Controllers\ApmController;
use App\Http\Controllers\EmployeeAccountController;
use App\Http\Controllers\MasterController;
use Illuminate\Support\Facades\Route;

// Halaman Publik Kiosk Anjungan Pendaftaran Mandiri (APM) - Tanpa Login
Route::prefix('apm')->name('apm.')->group(function () {
    Route::get('/', [ApmController::class, 'index'])->name('index');
    Route::post('/lookup', [ApmController::class, 'lookupPatient'])->name('lookup');
    Route::post('/checkin', [ApmController::class, 'storeCheckIn'])->name('checkin');
    Route::get('/ticket/{registration}', [ApmController::class, 'ticket'])->name('ticket');
});

// Modul Master Data Rumah Sakit (Admin)
Route::middleware(['auth', 'role:admin'])->prefix('master')->name('master.')->group(function () {
    Route::get('/employee-accounts', [EmployeeAccountController::class, 'index'])->name('employee-accounts.index');
    Route::post('/employee-accounts', [EmployeeAccountController::class, 'store'])->name('employee-accounts.store');
    Route::put('/employee-accounts/{account}', [EmployeeAccountController::class, 'update'])->name('employee-accounts.update');
    Route::delete('/employee-accounts/{account}', [EmployeeAccountController::class, 'destroy'])->name('employee-accounts.destroy');

    Route::get('/polyclinics', [MasterController::class, 'polyclinics'])->name('polyclinics.index');
    Route::post('/polyclinics', [MasterController::class, 'storePolyclinic'])->name('polyclinics.store');
    Route::put('/polyclinics/{polyclinic}', [MasterController::class, 'updatePolyclinic'])->name('polyclinics.update');
    Route::delete('/polyclinics/{polyclinic}', [MasterController::class, 'destroyPolyclinic'])->name('polyclinics.destroy');

    Route::get('/doctors', [MasterController::class, 'doctors'])->name('doctors.index');
    Route::post('/doctors', [MasterController::class, 'storeDoctor'])->name('doctors.store');
    Route::put('/doctors/{doctor}', [MasterController::class, 'updateDoctor'])->name('doctors.update');
    Route::delete('/doctors/{doctor}', [MasterController::class, 'destroyDoctor'])->name('doctors.destroy');

    Route::get('/medicines', [MasterController::class, 'medicines'])->name('medicines.index');
    Route::post('/medicines', [MasterController::class, 'storeMedicine'])->name('medicines.store');
    Route::put('/medicines/{medicine}', [MasterController::class, 'updateMedicine'])->name('medicines.update');
});
