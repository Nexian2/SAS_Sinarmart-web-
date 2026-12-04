<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JejakController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemasokController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);

// Sinkronisasi offline-to-online dari aplikasi desktop (token, tanpa session web).
Route::post('/api/sinkronisasi', [SyncController::class, 'store']);

Route::middleware('guest.custom')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth.custom');

Route::middleware('auth.custom')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Barang & stok — Pemilik dan Admin Gudang.
    Route::middleware('role:pemilik,admin_gudang')->group(function (): void {
        Route::get('/barang', [BarangController::class, 'index']);
        Route::get('/barang/create', [BarangController::class, 'create']);
        Route::post('/barang', [BarangController::class, 'store']);
        Route::get('/barang/{kode}/edit', [BarangController::class, 'edit']);
        Route::post('/barang/{kode}/toggle', [BarangController::class, 'toggle']);
        Route::post('/barang/{kode}', [BarangController::class, 'update']);

        // Pemasok (tambah/ubah).
        Route::get('/pemasok/create', [PemasokController::class, 'create']);
        Route::post('/pemasok', [PemasokController::class, 'store']);
        Route::get('/pemasok/{id}/edit', [PemasokController::class, 'edit']);
        Route::post('/pemasok/{id}', [PemasokController::class, 'update']);

        // Penerimaan barang (catat).
        Route::get('/penerimaan/create', [PenerimaanController::class, 'create']);
        Route::post('/penerimaan', [PenerimaanController::class, 'store']);

        // Pesanan pembelian (PO), utang dagang, dan retur pemasok.
        Route::get('/pembelian', [PembelianController::class, 'index']);
        Route::get('/pembelian/create', [PembelianController::class, 'create']);
        Route::post('/pembelian', [PembelianController::class, 'store']);
        Route::get('/pembelian/{id}', [PembelianController::class, 'show']);
        Route::get('/utang', [PenerimaanController::class, 'utang']);
        Route::post('/utang/{id}/bayar', [PenerimaanController::class, 'payDebt']);
        Route::get('/retur-pemasok', [PenerimaanController::class, 'supplierReturns']);
        Route::post('/retur-pemasok/{id}/klaim', [PenerimaanController::class, 'claimSupplierReturn']);
    });

    // Informasi pemasok & faktur barang masuk — boleh dibaca pemasok (hanya lihat).
    Route::middleware('role:pemilik,admin_gudang,pemasok')->group(function (): void {
        Route::get('/pemasok', [PemasokController::class, 'index']);
        Route::get('/penerimaan', [PenerimaanController::class, 'index']);
        Route::get('/penerimaan/{id}', [PenerimaanController::class, 'show']);
    });

    // Pesanan restok & konfirmasi pengiriman — khusus akun pemasok.
    Route::middleware('role:pemasok')->group(function (): void {
        Route::get('/pemasok/pesanan', [PembelianController::class, 'supplierOrders']);
        Route::post('/pemasok/pesanan/{id}/konfirmasi', [PembelianController::class, 'confirmSupplierOrder']);
    });

    Route::post('/penerimaan/{id}/verifikasi', [PenerimaanController::class, 'verify'])
        ->middleware('role:pemilik');

    // Kasir.
    Route::middleware('role:kasir')->group(function (): void {
        Route::get('/kasir', [KasirController::class, 'index']);
        Route::post('/kasir/checkout', [KasirController::class, 'checkout']);
    });

    Route::get('/kasir/struk/{id}', [KasirController::class, 'receipt'])
        ->middleware('role:kasir,pemilik');

    // Transaksi.
    Route::middleware('role:pemilik,kasir')->group(function (): void {
        Route::get('/transaksi', [TransaksiController::class, 'index']);
        Route::get('/transaksi/{id}', [TransaksiController::class, 'show']);
    });

    Route::post('/transaksi/{id}/duplikat', [TransaksiController::class, 'markDuplicate'])
        ->middleware('role:pemilik');

    // Retur.
    Route::middleware('role:pemilik,kasir')->group(function (): void {
        Route::get('/retur', [ReturController::class, 'index']);
        Route::get('/retur/create', [ReturController::class, 'create']);
        Route::post('/retur', [ReturController::class, 'store']);
    });

    Route::post('/retur/{id}/verifikasi', [ReturController::class, 'verify'])
        ->middleware('role:pemilik');

    // Shift.
    Route::middleware('role:pemilik,kasir')->group(function (): void {
        Route::get('/shift', [ShiftController::class, 'index']);
        Route::get('/shift/{id}', [ShiftController::class, 'show']);
    });

    Route::post('/shift/buka', [ShiftController::class, 'open'])->middleware('role:kasir');
    Route::post('/shift/{id}/tutup', [ShiftController::class, 'close'])->middleware('role:kasir');

    // Kelola pengguna.
    Route::middleware('role:pemilik')->group(function (): void {
        Route::get('/pengguna', [PenggunaController::class, 'index']);
        Route::get('/pengguna/create', [PenggunaController::class, 'create']);
        Route::post('/pengguna', [PenggunaController::class, 'store']);
        Route::get('/pengguna/{id}/edit', [PenggunaController::class, 'edit']);
        Route::post('/pengguna/{id}/nonaktifkan', [PenggunaController::class, 'deactivate']);
        Route::post('/pengguna/{id}', [PenggunaController::class, 'update']);

        // Laporan & jejak perubahan.
        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::get('/laporan/ekspor', [LaporanController::class, 'export']);
        Route::get('/jejak', [JejakController::class, 'index']);
    });
});
