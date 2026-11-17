<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EkspedisiController;

// Publik & Auth
Route::get('/', [EkspedisiController::class, 'publik']);
Route::post('/login', [EkspedisiController::class, 'login']);
Route::get('/logout', [EkspedisiController::class, 'logout']);
Route::post('/ganti-password', [EkspedisiController::class, 'gantiPasswordStaf']);

// Admin Loket
Route::get('/admin/input', [EkspedisiController::class, 'formInput']);
Route::post('/admin/paket/simpan', [EkspedisiController::class, 'simpanPaket']);
Route::get('/admin/paket', [EkspedisiController::class, 'daftarPaket']);
Route::post('/admin/paket/status', [EkspedisiController::class, 'ubahStatus']);

Route::get('/admin/cod-kurir', [EkspedisiController::class, 'halamanCodKurir']);
Route::post('/admin/cod/setor', [EkspedisiController::class, 'konfirmasiSetoranCod']);
Route::post('/admin/kurir/simpan', [EkspedisiController::class, 'simpanKurir']);
Route::post('/admin/kurir/status', [EkspedisiController::class, 'toggleStatusKurir']);
Route::post('/admin/kurir/reset-sandi', [EkspedisiController::class, 'resetSandiKurir']);
Route::post('/admin/pelanggan/simpan', [EkspedisiController::class, 'simpanPelanggan']);

// Manajer
Route::get('/manajer', [EkspedisiController::class, 'halamanManajer']);
Route::post('/manajer/tarif', [EkspedisiController::class, 'updateTarif']);

// REST API untuk APK Mobile Kurir (Butir 12-14)
Route::prefix('api/kurir')->group(function () {
    Route::post('/login', [EkspedisiController::class, 'apiLoginKurir']);
    Route::post('/ganti-password', [EkspedisiController::class, 'apiGantiPassword']);
    Route::get('/paket', [EkspedisiController::class, 'apiDaftarPaket']);
    Route::post('/paket/update', [EkspedisiController::class, 'apiUpdateStatusPaket']);
    Route::get('/cod', [EkspedisiController::class, 'apiRekapCod']);
});
Route::delete("/admin/paket/{id}", [EkspedisiController::class, "destroyPaket"])->name("admin.paket.destroy");

Route::post("/admin/import-csv", [App\Http\Controllers\EkspedisiController::class, "importCsv"])->name("admin.import.csv");
