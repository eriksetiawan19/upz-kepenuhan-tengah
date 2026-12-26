<?php

use App\Http\Controllers\User\Master\MasjidController;
use App\Http\Controllers\User\Master\PetugasMasjidController;
use Illuminate\Support\Facades\Route;

// Nama route master.masjid.* (bukan masjid.*): awalan masjid. khusus area masjid, lihat FunctionHelper::guard().

Route::controller(MasjidController::class)->prefix('masjid')->name('masjid.')->group(function () {
    $p = 'masjid';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/peta', 'map')->name('map')->middleware("permission:$p.view");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});

Route::controller(PetugasMasjidController::class)->prefix('petugas-masjid')->name('petugas_masjid.')->group(function () {
    $p = 'petugas_masjid';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::put('/{id}/reset-password', 'resetPassword')->name('reset_password')->middleware("permission:$p.reset_password");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});
