<?php

use App\Http\Controllers\User\Pengguna\LogAktivitasController;
use App\Http\Controllers\User\Pengguna\RoleController;
use App\Http\Controllers\User\Pengguna\UserController;
use Illuminate\Support\Facades\Route;

Route::controller(UserController::class)->prefix('user')->name('user.')->group(function () {
    $p = 'user';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::put('/{id}/reset-password', 'resetPassword')->name('reset_password')->middleware("permission:$p.reset_password");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});

Route::controller(RoleController::class)->prefix('role')->name('role.')->group(function () {
    $p = 'role';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
    Route::get('/{id}/permission', 'permission')->name('permission')->middleware("permission:$p.permission");
    Route::put('/{id}/permission', 'storePermission')->name('store_permission')->middleware("permission:$p.permission");
});

Route::controller(LogAktivitasController::class)->prefix('log-aktivitas')->name('log_aktivitas.')->group(function () {
    $p = 'log_aktivitas';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
});
