<?php

use App\Http\Controllers\User\ZakatFitrah\PeriodeController;
use Illuminate\Support\Facades\Route;

Route::controller(PeriodeController::class)->prefix('periode')->name('periode.')->group(function () {
    $p = 'periode';
    Route::get('/', 'index')->name('index')->middleware("permission:$p.view");
    Route::get('/defaults', 'defaults')->name('defaults')->middleware("permission:$p.create");
    Route::get('/{id}', 'show')->name('show')->middleware("permission:$p.view");
    Route::post('/', 'store')->name('store')->middleware("permission:$p.create");
    Route::put('/{id}', 'update')->name('update')->middleware("permission:$p.edit");
    Route::put('/{id}/open', 'open')->name('open')->middleware("permission:$p.edit");
    Route::put('/{id}/close', 'close')->name('close')->middleware("permission:$p.edit");
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware("permission:$p.delete");
});
