<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

// Route Public
// Route Master
Route::prefix('master')->name('master.')->middleware(['web_visitor'])->group(function () {
    // Default
    Route::prefix('core')->name('core.')->group(function () {
        Route::get('/', [Api\public\MasterController::class, 'get_data_core'])->name('data');
    });
});
// End Route Master
// End Route Public

// Route Auth Handle
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('login', [Api\AuthController::class, 'login'])->middleware('throttle:100,1')->name('login');
    // Route::post('forgot-password', [Api\AuthController::class, 'forgot_password'])->middleware('throttle:password-reset')->name('forgot-password'); // Not already
    // Route::post('reset-password', [Api\AuthController::class, 'reset_password'])->name('reset-password'); // Not already
    Route::middleware(['auth:sanctum', 'update_last_active'])->group(function () {
        Route::post('refresh-token', [Api\AuthController::class, 'refresh_token'])->name('refresh-token');
        Route::post('logout', [Api\AuthController::class, 'logout'])->name('logout');
        // Auth Profile
        Route::get('me', [Api\AuthController::class, 'profile'])->name('me');
        Route::post('change-profile', [Api\AuthController::class, 'change_profile'])->middleware(['active_user'])->name('change-profile');
        Route::post('change-password', [Api\AuthController::class, 'change_password'])->middleware(['active_user'])->name('change-password');
        Route::delete('delete-profile-photo', [Api\AuthController::class, 'delete_profile_photo'])->middleware(['active_user'])->name('delete-profile-photo');
        Route::post('logout-token-session', [Api\AuthController::class, 'logout_other_devices'])->middleware(['active_user', 'is_change_password'])->name('logout-token-session');
        // 2FA Management
        Route::prefix('2fa')->name('2fa.')->middleware(['active_user', 'is_change_password'])->group(function () {
            Route::post('generate-secret', [Api\AuthController::class, 'generate_2fa_secret'])->middleware(['throttle:6,1'])->name('2fa.generate-secret');
            Route::post('enable', [Api\AuthController::class, 'enable_2fa'])->name('2fa.enable');
            Route::post('disable', [Api\AuthController::class, 'disable_2fa'])->name('2fa.disable');
            Route::get('show-recovery-codes', [Api\AuthController::class, 'show_recovery_codes'])->name('2fa.show-recovery-codes');
            Route::post('generate-recovery-codes', [Api\AuthController::class, 'generate_recovery_codes'])->middleware(['throttle:6,1'])->name('2fa.generate-recovery-codes');
        });
    });
});
// End Route Auth Handle

// Route Auth Verified
// List without some middleware
Route::middleware(['auth:sanctum', 'verified', 'update_last_active'])->group(function () {
    Route::get('jabatan/get-list', [Api\JabatanController::class, 'get_list'])->name('jabatan.list');
    Route::get('pegawai/get-list', [Api\PegawaiController::class, 'get_list'])->name('pegawai.list');
});

Route::middleware(['auth:sanctum', 'active_user', 'verified', 'update_last_active'])->group(function () {
    // Route Module User
    Route::prefix('users')->name('users.')->middleware(['is_change_password', 'users:1'])->group(function () {
        Route::get('get-count-data', [Api\UserController::class, 'get_count_data'])->name('count-data');
        Route::get('get-data', [Api\UserController::class, 'get_data'])->name('data');
        Route::post('detail', [Api\UserController::class, 'get_detail'])->name('detail');
        Route::post('create', [Api\UserController::class, 'act_create'])->name('create');
        Route::post('update', [Api\UserController::class, 'act_update'])->name('update');
        Route::post('delete-photo', [Api\UserController::class, 'act_delete_photo'])->name('delete-photo');
        Route::post('nonactive', [Api\UserController::class, 'act_nonactive'])->name('nonactive');
        Route::post('delete', [Api\UserController::class, 'act_delete'])->name('delete');
        Route::post('force-delete', [Api\UserController::class, 'act_force_delete'])->name('force-delete');
        Route::post('restore', [Api\UserController::class, 'act_restore'])->name('restore');
        Route::post('reset-password', [Api\UserController::class, 'act_reset_password'])->name('reset-password');
        Route::post('reset-two-factor', [Api\UserController::class, 'act_reset_two_factor'])->name('reset-two-factor');
        Route::get('export', [Api\UserController::class, 'act_export'])->name('export');
    });

    // Route Module Jabatan
    Route::get('/jabatan', [Api\JabatanController::class, 'index'])->name('jabatan.index');
    Route::get('/jabatan/{id}', [Api\JabatanController::class, 'show'])->name('jabatan.show');
    Route::prefix('jabatan')->name('jabatan.')->middleware('users:1')->group(function () {
        Route::post('/', [Api\JabatanController::class, 'store'])->name('store');
        Route::put('{id}', [Api\JabatanController::class, 'update'])->name('update');
        Route::delete('{id}', [Api\JabatanController::class, 'destroy'])->name('destroy');
    });

    // Route Module Pegawai
    Route::get('/pegawai', [Api\PegawaiController::class, 'index'])->name('pegawai.index');
    Route::get('/pegawai/{id}', [Api\PegawaiController::class, 'show'])->name('pegawai.show');
    Route::get('/pegawai/{id}/gaji', [Api\PegawaiController::class, 'gaji'])->name('pegawai.gaji');
    Route::prefix('pegawai')->name('pegawai.')->middleware('users:1')->group(function () {
        Route::post('/', [Api\PegawaiController::class, 'store'])->name('store');
        Route::put('{id}', [Api\PegawaiController::class, 'update'])->name('update');
        Route::delete('{id}', [Api\PegawaiController::class, 'destroy'])->name('destroy');
    });

    // Route Module Presensi
    Route::get('/presensi', [Api\PresensiController::class, 'index'])->name('presensi.index');
    Route::get('/presensi/{id}', [Api\PresensiController::class, 'show'])->name('presensi.show');
    Route::middleware('users:1')->group(function () {
        Route::post('/presensi', [Api\PresensiController::class, 'store'])->name('presensi.store');
        Route::put('/presensi/{id}', [Api\PresensiController::class, 'update'])->name('presensi.update');
        Route::delete('/presensi/{id}', [Api\PresensiController::class, 'destroy'])->name('presensi.destroy');
    });

    // // Route Module Jabatan
    // Route::prefix('jabatan')->name('jabatan.')->middleware(['is_change_password', 'users:1'])->group(function () {
    //     Route::get('get-count-data', [Api\JabatanController::class, 'get_count_data'])->name('count-data');
    //     Route::get('get-data', [Api\JabatanController::class, 'get_data'])->name('data');
    //     Route::post('detail', [Api\JabatanController::class, 'get_detail'])->name('detail');
    //     Route::post('create', [Api\JabatanController::class, 'act_create'])->name('create');
    //     Route::put('update', [Api\JabatanController::class, 'act_update'])->name('update');
    //     Route::delete('delete', [Api\JabatanController::class, 'act_delete'])->name('delete');
    //     Route::get('export', [Api\JabatanController::class, 'act_export'])->name('export');
    // });

    // // Route Module Pegawai
    // Route::prefix('pegawai')->name('pegawai.')->middleware(['is_change_password', 'users:1,2'])->group(function () {
    //     Route::get('get-count-data', [Api\PegawaiController::class, 'get_count_data'])->name('count-data');
    //     Route::get('get-data', [Api\PegawaiController::class, 'get_data'])->name('data');
    //     Route::post('detail', [Api\PegawaiController::class, 'get_detail'])->name('detail');
    //     Route::post('create', [Api\PegawaiController::class, 'act_create'])->name('create');
    //     Route::put('update', [Api\PegawaiController::class, 'act_update'])->name('update');
    //     Route::delete('delete', [Api\PegawaiController::class, 'act_delete'])->name('delete');
    //     Route::get('export', [Api\PegawaiController::class, 'act_export'])->name('export');
    // });

    // // Route Module Presensi
    // Route::prefix('presensi')->name('presensi.')->middleware(['is_change_password', 'users:1,2'])->group(function () {
    //     Route::get('get-count-data', [Api\PresensiController::class, 'get_count_data'])->name('count-data');
    //     Route::get('get-data', [Api\PresensiController::class, 'get_data'])->name('data');
    //     Route::post('detail', [Api\PresensiController::class, 'get_detail'])->name('detail');
    //     Route::post('create', [Api\PresensiController::class, 'act_create'])->name('create');
    //     Route::put('update', [Api\PresensiController::class, 'act_update'])->name('update');
    //     Route::delete('delete', [Api\PresensiController::class, 'act_delete'])->name('delete');
    //     Route::get('export', [Api\PresensiController::class, 'act_export'])->name('export');
    // });

    // Route Module Dashboard
    Route::get('/dashboard', [Api\DashboardController::class, 'index']);

    // Route Report
    Route::get('/laporan/gaji', [Api\LaporanController::class, 'gajiBulanan']);
});
// End Route Auth Verified
