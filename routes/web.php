<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EkspedisiController;

Route::get('/', [EkspedisiController::class, 'publik']);
Route::post('/login', [EkspedisiController::class, 'login']);
Route::get('/logout', [EkspedisiController::class, 'logout']);

Route::get('/admin/input', [EkspedisiController::class, 'formInput']);
Route::post('/admin/paket/simpan', [EkspedisiController::class, 'simpanPaket']);

Route::get('/admin/paket', [EkspedisiController::class, 'daftarPaket']);
Route::post('/admin/paket/status', [EkspedisiController::class, 'ubahStatus']);

Route::get('/admin/cod-kurir', [EkspedisiController::class, 'halamanCodKurir']);
Route::post('/admin/kurir/simpan', [EkspedisiController::class, 'simpanKurir']);

Route::get('/manajer', [EkspedisiController::class, 'halamanManajer']);
Route::post('/manajer/tarif', [EkspedisiController::class, 'updateTarif']);

// Endpoint REST API buat APK Ionic Kurir
Route::post('/api/kurir/login', [EkspedisiController::class, 'apiLoginKurir']);