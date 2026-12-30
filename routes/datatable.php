<?php

use App\Http\Controllers\Datatable\MasterController;
use App\Http\Controllers\Datatable\PenggunaController;
use App\Http\Controllers\Datatable\ZakatFitrahController;
use Illuminate\Support\Facades\Route;

// Nama route = datatable.<routePrefix controller>, dipanggil via FunctionHelper::routeDatatable($routePrefix)

Route::controller(MasterController::class)->prefix('master')->name('master.')->group(function () {
    Route::post('masjid', 'masjid')->name('masjid')->middleware('permission:masjid.view');
    Route::post('petugas-masjid', 'petugasMasjid')->name('petugas_masjid')->middleware('permission:petugas_masjid.view');
});

Route::controller(ZakatFitrahController::class)->prefix('zakat-fitrah')->name('zakat_fitrah.')->group(function () {
    Route::post('periode', 'periode')->name('periode')->middleware('permission:periode.view');
    Route::post('pelaporan', 'pelaporan')->name('pelaporan')->middleware('permission:pelaporan.view');
});

Route::controller(PenggunaController::class)->prefix('pengguna')->name('pengguna.')->group(function () {
    Route::post('user', 'user')->name('user')->middleware('permission:user.view');
    Route::post('role', 'role')->name('role')->middleware('permission:role.view');
    Route::post('log-aktivitas', 'logAktivitas')->name('log_aktivitas')->middleware('permission:log_aktivitas.view');
});
