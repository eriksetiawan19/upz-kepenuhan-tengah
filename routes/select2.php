<?php

use App\Http\Controllers\Select2Controller;
use Illuminate\Support\Facades\Route;

Route::controller(Select2Controller::class)->group(function () {
    Route::get('role', 'role')->name('role')->middleware('permission:user.view');
    Route::get('user', 'user')->name('user')->middleware('permission:log_aktivitas.view_all');
    Route::get('masjid', 'masjid')->name('masjid')->middleware('permission:petugas_masjid.view|pelaporan.view');
});
