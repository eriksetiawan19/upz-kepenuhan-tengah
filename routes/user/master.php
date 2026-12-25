<?php

use App\Http\Controllers\User\Master\MosqueController;
use App\Http\Controllers\User\Master\MosqueStaffController;
use Illuminate\Support\Facades\Route;

// Nama route master.mosque.* (bukan mosque.*): awalan mosque. khusus area masjid, lihat FunctionHelper::guard().

Route::controller(MosqueController::class)->prefix('mosque')->name('mosque.')->group(function () {
    $p = 'mosque';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/map', 'map')->name('map')->middleware("permission:$p.view");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});

Route::controller(MosqueStaffController::class)->prefix('mosque-staff')->name('mosque_staff.')->group(function () {
    $p = 'mosque_staff';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::put('/{id}/reset-password', 'resetPassword')->name('reset_password')->middleware("permission:$p.reset_password");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});
