<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/u/dashboard');

/* ---------------------------------------------------------------------
 * Pengurus UPZ (guard web, RBAC)
 * --------------------------------------------------------------------- */
// Satu login untuk pengurus (guard web) & petugas masjid (guard masjid).
Route::middleware(['guest:web,masjid', 'preventBackHistory'])->controller(AuthController::class)->group(function () {
    Route::get('/login', 'index')->name('login');
    Route::post('/login', 'auth')->name('auth')->middleware('throttle:30,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth:web');

Route::middleware(['auth:web', 'active', 'preventBackHistory'])->prefix('u')->group(base_path('routes/user/_user.php'));

Route::middleware(['auth:web', 'active'])->prefix('datatable')->name('datatable.')->group(base_path('routes/datatable.php'));

Route::middleware(['auth:web', 'active'])->prefix('select2')->name('select2.')->group(base_path('routes/select2.php'));

/* ---------------------------------------------------------------------
 * Masjid (guard masjid). Semua route bernama masjid.* — dipakai FunctionHelper::guard().
 * --------------------------------------------------------------------- */
Route::prefix('m')->name('masjid.')->group(function () {
    // Halaman login masjid = halaman login bersama.
    Route::redirect('/login', '/login');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth:masjid');

    Route::middleware(['auth:masjid', 'active:masjid', 'preventBackHistory'])->group(base_path('routes/masjid/_masjid.php'));
});
