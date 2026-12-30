<?php

use App\Http\Controllers\User\ZakatFitrah\PembagianController;
use App\Http\Controllers\User\ZakatFitrah\PeriodeController;
use App\Http\Controllers\User\ZakatFitrah\PelaporanController;
use Illuminate\Support\Facades\Route;

Route::controller(PeriodeController::class)->prefix('periode')->name('periode.')->group(function () {
    $p = 'periode';
    Route::get('/', 'index')->name('index')->middleware('permission:periode.view|pelaporan.view|pembagian.view');
    Route::get('/defaults', 'defaults')->name('defaults')->middleware("permission:$p.create");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});

Route::controller(PelaporanController::class)->prefix('pelaporan')->name('pelaporan.')->group(function () {
    $p = 'pelaporan';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/create', 'create')->name('create')->middleware("permission:$p.create");
    Route::get('/{id}/edit', 'edit')->name('edit')->middleware("permission:$p.edit");
    Route::get('/{id}/detail', 'detail')->name('detail')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::put('/{id}/verify', 'verify')->name('verify')->middleware("permission:$p.verify");
    Route::put('/{id}/return', 'return')->name('return')->middleware("permission:$p.verify");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});

Route::controller(PembagianController::class)->prefix('pembagian')->name('pembagian.')->group(function () {
    $p = 'pembagian';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::put('/{id}/asnaf', 'updateAsnaf')->name('update_asnaf')->middleware("permission:$p.edit");
    Route::put('/{id}/mustahik/{masjid}', 'updateMustahik')->name('update_mustahik')->middleware("permission:$p.edit");
    Route::put('/{id}/finalize', 'finalize')->name('finalize')->middleware("permission:$p.finalize");
    Route::put('/{id}/unfinalize', 'unfinalize')->name('unfinalize')->middleware("permission:$p.finalize");
});
