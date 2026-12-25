<?php

use App\Http\Controllers\Datatable\MasterController;
use App\Http\Controllers\Datatable\UserManagementController;
use Illuminate\Support\Facades\Route;

// Nama route = datatable.<routePrefix controller>, dipanggil via FunctionHelper::routeDatatable($routePrefix)

Route::controller(MasterController::class)->prefix('master')->name('master.')->group(function () {
    Route::post('mosque', 'mosque')->name('mosque')->middleware('permission:mosque.view');
    Route::post('mosque-staff', 'mosqueStaff')->name('mosque_staff')->middleware('permission:mosque_staff.view');
});

Route::controller(UserManagementController::class)->prefix('user-management')->name('user_management.')->group(function () {
    Route::post('user', 'user')->name('user')->middleware('permission:user.view');
    Route::post('role', 'role')->name('role')->middleware('permission:role.view');
    Route::post('activity-log', 'activityLog')->name('activity_log')->middleware('permission:activity_log.view');
});
