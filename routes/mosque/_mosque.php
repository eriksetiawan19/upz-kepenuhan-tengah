<?php

use App\Http\Controllers\Mosque\DashboardController;
use App\Http\Controllers\Mosque\ProfileController;
use App\Http\Controllers\Mosque\StaffController;
use Illuminate\Support\Facades\Route;

// Prefix URL /m dan nama route mosque.* diberikan di routes/web.php.

Route::redirect('/', '/m/dashboard');

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

Route::controller(StaffController::class)->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/datatable', 'datatable')->name('datatable');
    Route::get('/{id}', 'show')->name('show');
    Route::post('/', 'store')->name('store');
    Route::put('/{id}', 'update')->name('update');
    Route::put('/{id}/reset-password', 'resetPassword')->name('reset_password');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/password', 'updatePassword')->name('update_password');
});
