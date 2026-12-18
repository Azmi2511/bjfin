<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\MasterDataController;
use App\Http\Controllers\Web\ValidationController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\TransaksiController;
use App\Http\Controllers\Web\LanguageController;

/*
|--------------------------------------------------------------------------
| Web Routes - BUMDesa Kuala Alam Management Web Portal
|--------------------------------------------------------------------------
| Arsitektur modular per fitur: Dashboard, Validasi, Transaksi, Laporan, & Profil.
*/

Route::middleware('auth')->group(function () {
    // 1. Dashboard Eksekutif
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Verifikasi & Validasi Transaksi (Otoritas Bendahara Umum)
    Route::middleware('role:bendahara_umum')->prefix('validation')->name('validation')->group(function () {
        Route::get('/', [ValidationController::class, 'index']);
        Route::post('approve-bulk', [ValidationController::class, 'approveBulk'])->name('.approve-bulk');
        Route::post('{id}/approve', [ValidationController::class, 'approve'])->name('.approve');
        Route::post('{id}/reject', [ValidationController::class, 'reject'])->name('.reject');
    });

    // 3. Pelaporan SAK ETAP & Ekspor Excel Format Resmi Pemerintah
    Route::prefix('reports')->name('reports')->group(function () {
        Route::get('/', [ReportController::class, 'index']);
        Route::get('download-excel', [ReportController::class, 'downloadExcel'])->name('.download-excel');
        Route::post('{id}/submit', [ReportController::class, 'submitReport'])->middleware('role:bendahara_umum')->name('.submit');
        Route::post('{id}/approve', [ReportController::class, 'approveReport'])->middleware('role:direktur')->name('.approve');
        Route::get('{id}/verify', [ReportController::class, 'verifyReport'])->name('.verify');
    });

    // 4. Pencatatan Transaksi (Unit Lapangan & Kas Pusat BUMDesa)
    Route::prefix('transaksi')->name('transaksi.')->group(function () {
        // Pencatatan Lapangan Unit Usaha (Wifi, USP, Kebun)
        Route::get('unit-input', [TransaksiController::class, 'unitInput'])->name('unit-input');
        Route::post('unit-store', [TransaksiController::class, 'storeUnitTransaction'])->name('unit-store');
        Route::post('master-store', [TransaksiController::class, 'storeMasterEntry'])->name('master-store');
        Route::delete('master-destroy/{id}', [TransaksiController::class, 'destroyMasterEntry'])->name('master-destroy');

        // Pencatatan Kas Pusat & Memorial (Bendahara Umum)
        Route::middleware('role:bendahara_umum')->group(function () {
            Route::get('umum-input', [TransaksiController::class, 'umumInput'])->name('umum-input');
            Route::post('umum-store', [TransaksiController::class, 'storeUmumTransaction'])->name('umum-store');
            Route::put('{id}', [TransaksiController::class, 'updateTransaction'])->name('update');
            Route::delete('{id}', [TransaksiController::class, 'destroyTransaction'])->name('destroy');
        });

        // Kelola Riwayat Transaksi Seluruh BUMDesa
        Route::get('riwayat', [TransaksiController::class, 'riwayatIndex'])->name('riwayat');
        Route::get('{id}', [TransaksiController::class, 'showTransaction'])->name('show');
    });

    // 4b. Kelola Data Master Terpadu (Otoritas Bendahara Umum)
    Route::middleware('role:bendahara_umum')->prefix('master')->name('master.')->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');
        Route::post('coa', [MasterDataController::class, 'storeCoa'])->name('coa.store');
        Route::delete('coa/{kode}', [MasterDataController::class, 'destroyCoa'])->name('coa.destroy');
        Route::post('units', [MasterDataController::class, 'storeUnit'])->name('units.store');
        Route::delete('units/{id}', [MasterDataController::class, 'destroyUnit'])->name('units.destroy');
        Route::post('users', [MasterDataController::class, 'storeUser'])->name('users.store');
        Route::delete('users/{id}', [MasterDataController::class, 'destroyUser'])->name('users.destroy');
        Route::post('entries', [MasterDataController::class, 'storeEntry'])->name('entries.store');
        Route::delete('entries/{id}', [MasterDataController::class, 'destroyEntry'])->name('entries.destroy');
    });

    // 5. User Profile & 2FA Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Pengalih Bahasa Aplikasi (Bebas diakses pengguna masuk maupun tamu)
Route::match(['get', 'post'], '/locale/{locale}', [LanguageController::class, 'switchLocale'])->name('locale.switch');

require __DIR__.'/auth.php';

