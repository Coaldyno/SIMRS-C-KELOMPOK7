<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Route::has('login')) {
        return response('SIMRS Instalasi Rawat Jalan — Menunggu modul autentikasi.', 200);
    }

    return auth()->check() && Route::has('dashboard')
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

if (class_exists(AuthController::class)) {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        if (class_exists(DashboardController::class)) {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        }
    });
}

foreach (glob(__DIR__.'/modules/*.php') ?: [] as $moduleRouteFile) {
    require $moduleRouteFile;
}
