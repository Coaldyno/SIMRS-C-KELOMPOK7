<?php

// Modul EMR Poliklinik: skrining TTV, SOAP, ICD-10, dan surat kontrol (Agnes)git add -A

use App\Http\Controllers\MedicalRecordController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:perawat,dokter'])->prefix('emr')->name('emr.')->group(function () {
    Route::get('/', [MedicalRecordController::class, 'index'])->name('index');
    Route::get('/icd10', [MedicalRecordController::class, 'icd10Catalog'])->name('icd10');
    Route::get('/icd10/search', [MedicalRecordController::class, 'searchIcd10'])->name('icd10.search');
    Route::post('/{registration}/call', [MedicalRecordController::class, 'callPatient'])->name('call');
    Route::get('/{registration}/examine', [MedicalRecordController::class, 'examine'])->name('examine');
    Route::post('/{registration}/ttv', [MedicalRecordController::class, 'saveTtv'])->name('ttv.save');
    Route::post('/{registration}/soap', [MedicalRecordController::class, 'saveSoap'])->name('soap.save');
    Route::get('/{registration}/resume', [MedicalRecordController::class, 'printResume'])->name('resume');
    Route::get('/{registration}/letter', [MedicalRecordController::class, 'printFollowUpLetter'])->name('letter');
});
