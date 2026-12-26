<?php

use App\Http\Controllers\Masjid\DashboardController;
use App\Http\Controllers\Masjid\ProfilController;
use App\Http\Controllers\Masjid\PetugasController;
use Illuminate\Support\Facades\Route;

// Prefix URL /m dan nama route masjid.* diberikan di routes/web.php.

Route::redirect('/', '/m/dashboard');

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

Route::controller(PetugasController::class)->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/datatable', 'datatable')->name('datatable');
    Route::get('/{id}', 'show')->name('show');
    Route::post('/', 'store')->name('store');
    Route::put('/{id}', 'update')->name('update');
    Route::put('/{id}/reset-password', 'resetPassword')->name('reset_password');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

Route::controller(ProfilController::class)->prefix('profil')->name('profil.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/password', 'updatePassword')->name('update_password');
});
