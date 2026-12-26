<?php

use App\Http\Controllers\User\ZakatFitrah\PeriodeController;
use App\Http\Controllers\User\ZakatFitrah\SetoranController;
use Illuminate\Support\Facades\Route;

Route::controller(PeriodeController::class)->prefix('periode')->name('periode.')->group(function () {
    $p = 'periode';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/defaults', 'defaults')->name('defaults')->middleware("permission:$p.create");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});

Route::controller(SetoranController::class)->prefix('setoran')->name('setoran.')->group(function () {
    $p = 'setoran';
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
