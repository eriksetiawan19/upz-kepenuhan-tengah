<?php

use App\Http\Controllers\Mosque\DashboardController;
use App\Http\Controllers\Mosque\ProfileController;
use Illuminate\Support\Facades\Route;

// Prefix URL /mosque dan nama route mosque.* diberikan di routes/web.php.

Route::redirect('/', '/mosque/dashboard');

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/password', 'updatePassword')->name('update_password');
});
