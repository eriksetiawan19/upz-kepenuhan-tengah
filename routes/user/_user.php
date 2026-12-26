<?php

use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\ProfilController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/u/dashboard');

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

Route::controller(ProfilController::class)->prefix('profil')->name('profil.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/', 'update')->name('update');
    Route::put('/password', 'updatePassword')->name('update_password');
});

Route::name('master.')->group(base_path('routes/user/master.php'));
Route::name('zakat_fitrah.')->group(base_path('routes/user/zakat_fitrah.php'));
Route::name('pengguna.')->group(base_path('routes/user/pengguna.php'));
