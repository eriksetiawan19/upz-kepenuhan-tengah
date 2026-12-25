<?php

use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/u/dashboard');

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/', 'update')->name('update');
    Route::put('/password', 'updatePassword')->name('update_password');
});

Route::name('master.')->group(base_path('routes/user/master.php'));
Route::name('user_management.')->group(base_path('routes/user/user_management.php'));
