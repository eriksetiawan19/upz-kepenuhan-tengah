<?php

use App\Http\Controllers\Select2Controller;
use Illuminate\Support\Facades\Route;

Route::controller(Select2Controller::class)->group(function () {
    Route::get('role', 'role')->name('role')->middleware('permission:user.view');
    Route::get('user', 'user')->name('user')->middleware('permission:activity_log.view_all');
    Route::get('mosque', 'mosque')->name('mosque')->middleware('permission:mosque_staff.view');
});
