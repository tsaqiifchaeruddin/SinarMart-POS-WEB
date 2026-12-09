<?php

use App\Enums\Peran;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Kasir\ShiftController as KasirShiftController;
use App\Http\Controllers\Kasir\TransaksiController as KasirTransaksiController;
use App\Http\Controllers\Kasir\ReturController as KasirReturController;
use App\Http\Controllers\Gudang\DashboardController as GudangDashboardController;
use App\Http\Controllers\Gudang\BarangController as GudangBarangController;
use App\Http\Controllers\Gudang\PenerimaanController as GudangPenerimaanController;
use App\Http\Controllers\Gudang\PesananController as GudangPesananController;
use App\Http\Controllers\Gudang\ReturPemasokController as GudangReturPemasokController;
use App\Http\Controllers\Pemilik\DashboardController as PemilikDashboardController;
use App\Http\Controllers\Pemilik\TransaksiController as PemilikTransaksiController;
use App\Http\Controllers\Pemilik\ReturController as PemilikReturController;
use App\Http\Controllers\Pemilik\PenerimaanController as PemilikPenerimaanController;
use App\Http\Controllers\Pemilik\ShiftController as PemilikShiftController;
use App\Http\Controllers\Pemilik\LaporanController as PemilikLaporanController;
use App\Http\Controllers\Pemilik\PengaturanController as PemilikPengaturanController;
use App\Http\Controllers\Pemilik\PenggunaController as PemilikPenggunaController;
use App\Http\Controllers\Gudang\PemasokController;
use App\Http\Controllers\Gudang\KategoriController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isPemilik()) {
            return redirect()->route('pemilik.dashboard');
        } elseif ($user->isKasir()) {
            return redirect()->route('kasir.dashboard');
        } elseif ($user->isAdminGudang()) {
            return redirect()->route('gudang.dashboard');
        }
    }
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Kasir Routes
    Route::prefix('kasir')->middleware('role:' . Peran::KASIR->value . ',' . Peran::PEMILIK->value)->name('kasir.')->group(function () {
        Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');

        Route::get('/shift/buka', [KasirShiftController::class, 'bukaForm'])->name('shift.buka.form');
        Route::post('/shift/buka', [KasirShiftController::class, 'buka'])->name('shift.buka');
        Route::get('/shift/tutup', [KasirShiftController::class, 'tutupForm'])->name('shift.tutup.form');
        Route::post('/shift/tutup', [KasirShiftController::class, 'tutup'])->name('shift.tutup');
        Route::post('/shift/mutasi', [KasirShiftController::class, 'mutasi'])->name('shift.mutasi');

        Route::get('/transaksi/create', [KasirTransaksiController::class, 'create'])->name('transaksi.create');
        Route::post('/transaksi', [KasirTransaksiController::class, 'store'])->name('transaksi.store');
        Route::post('/transaksi/{transaksi}/add-item', [KasirTransaksiController::class, 'addItem'])->name('transaksi.add-item');
        Route::put('/transaksi/{transaksi}/item/{barangId}', [KasirTransaksiController::class, 'updateItem'])->name('transaksi.update-item');
        Route::delete('/transaksi/{transaksi}/item/{barangId}', [KasirTransaksiController::class, 'removeItem'])->name('transaksi.remove-item');
        Route::post('/transaksi/{transaksi}/discount', [KasirTransaksiController::class, 'applyDiscount'])->name('transaksi.discount');
        Route::get('/transaksi/{transaksi}/bayar', [KasirTransaksiController::class, 'bayarForm'])->name('transaksi.bayar.form');
        Route::post('/transaksi/{transaksi}/bayar', [KasirTransaksiController::class, 'bayar'])->name('transaksi.bayar');
        Route::post('/transaksi/{transaksi}/sync-offline', [KasirTransaksiController::class, 'syncOffline'])->name('transaksi.sync-offline');
        Route::get('/transaksi/{transaksi}/struk', [KasirTransaksiController::class, 'struk'])->name('transaksi.struk');
        Route::get('/transaksi/{transaksi}/print/{salinan?}', [KasirTransaksiController::class, 'printStruk'])->name('transaksi.print');
        Route::post('/transaksi/{transaksi}/batal', [KasirTransaksiController::class, 'batalkan'])->name('transaksi.batal');

        Route::get('/retur/create', [KasirReturController::class, 'create'])->name('retur.create');
        Route::post('/retur', [KasirReturController::class, 'store'])->name('retur.store');
        Route::get('/barang/search', [KasirTransaksiController::class, 'searchBarang'])->name('barang.search');
    });

    // Gudang Routes
    Route::prefix('gudang')->middleware('role:' . Peran::ADMIN_GUDANG->value . ',' . Peran::PEMILIK->value)->name('gudang.')->group(function () {
        Route::get('/dashboard', [GudangDashboardController::class, 'index'])->name('dashboard');

        Route::resource('barang', GudangBarangController::class)->except(['show', 'destroy']);
        Route::post('barang/{barang}/nonaktifkan', [GudangBarangController::class, 'nonaktifkan'])->name('barang.nonaktifkan');

        Route::resource('pemasok', PemasokController::class)->except(['show', 'destroy']);
        Route::post('pemasok/{pemasok}/nonaktifkan', [PemasokController::class, 'nonaktifkan'])->name('pemasok.nonaktifkan');

        Route::resource('kategori', KategoriController::class)->except(['show', 'destroy']);

        Route::resource('penerimaan', GudangPenerimaanController::class)->except(['edit', 'update', 'destroy']);
        Route::post('penerimaan/{penerimaan}/pembayaran', [GudangPenerimaanController::class, 'catatPembayaran'])->name('penerimaan.pembayaran');
        Route::post('penerimaan/{penerimaan}/pembayaran/{pembayaran}/lunasi', [GudangPenerimaanController::class, 'lunasiPembayaran'])->name('penerimaan.pembayaran.lunasi');

        Route::resource('pesanan', GudangPesananController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('pesanan/{pesanan}/kirim', [GudangPesananController::class, 'kirim'])->name('pesanan.kirim');
        Route::post('pesanan/{pesanan}/batal', [GudangPesananController::class, 'batal'])->name('pesanan.batal');

        Route::get('retur-pemasok', [GudangReturPemasokController::class, 'index'])->name('retur-pemasok.index');
        Route::post('retur-pemasok/{returPemasok}/terima', [GudangReturPemasokController::class, 'terima'])->name('retur-pemasok.terima');
    });

    // Pemilik Routes
    Route::prefix('pemilik')->middleware('role:' . Peran::PEMILIK->value)->name('pemilik.')->group(function () {
        Route::get('/dashboard', [PemilikDashboardController::class, 'index'])->name('dashboard');

        Route::get('/transaksi', [PemilikTransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [PemilikTransaksiController::class, 'show'])->name('transaksi.show');
        Route::post('/transaksi/{transaksi}/duplikat', [PemilikTransaksiController::class, 'flagDuplikat'])->name('transaksi.duplikat');

        Route::get('/retur', [PemilikReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/{retur}', [PemilikReturController::class, 'show'])->name('retur.show');
        Route::post('/retur/{retur}/setujui', [PemilikReturController::class, 'setujui'])->name('retur.setujui');
        Route::post('/retur/{retur}/tolak', [PemilikReturController::class, 'tolak'])->name('retur.tolak');

        Route::get('/penerimaan', [PemilikPenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('/penerimaan/{penerimaan}', [PemilikPenerimaanController::class, 'show'])->name('penerimaan.show');
        Route::post('/penerimaan/{penerimaan}/verifikasi', [PemilikPenerimaanController::class, 'verifikasi'])->name('penerimaan.verifikasi');

        Route::get('/shift', [PemilikShiftController::class, 'index'])->name('shift.index');
        Route::get('/shift/{shift}', [PemilikShiftController::class, 'show'])->name('shift.show');

        Route::get('/laporan', [PemilikLaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/produk-terlaris', [PemilikLaporanController::class, 'produkTerlaris'])->name('laporan.produk-terlaris');

        Route::get('/pengaturan', [PemilikPengaturanController::class, 'index'])->name('pengaturan');
        Route::put('/pengaturan', [PemilikPengaturanController::class, 'update'])->name('pengaturan.update');

        Route::resource('pengguna', PemilikPenggunaController::class)->except(['show']);
    });
});

require __DIR__.'/auth.php';