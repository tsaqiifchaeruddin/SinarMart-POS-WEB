<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use App\Services\TransaksiService;
use App\Models\Transaksi;
use App\Models\Retur;
use App\Models\PenerimaanBarang;
use App\Models\Barang;
use App\Models\Shift;
use App\Enums\StatusRetur;
use App\Enums\StatusPenerimaan;
use App\Enums\StatusShift;

class DashboardController extends Controller
{
    protected LaporanService $laporanService;
    protected TransaksiService $transaksiService;

    public function __construct(LaporanService $laporanService, TransaksiService $transaksiService)
    {
        $this->laporanService = $laporanService;
        $this->transaksiService = $transaksiService;
    }

    public function index()
    {
        $laporan = $this->laporanService->hariIni();
        $pendingRetur = Retur::where('status', StatusRetur::MENUNGGU)->count();
        $pendingPenerimaan = PenerimaanBarang::where('status', StatusPenerimaan::MENUNGGU)->count();
        $lowStockCount = Barang::where('aktif', true)->whereRaw('stok <= stok_minimum')->count();
        $topProductsHarian = $this->laporanService->getTopProductsByPeriod('harian');
        $topProductsMingguan = $this->laporanService->getTopProductsByPeriod('mingguan');
        $topProductsBulanan = $this->laporanService->getTopProductsByPeriod('bulanan');
        $penerimaanMenunggu = PenerimaanBarang::with('pemasok')
            ->where('status', StatusPenerimaan::MENUNGGU)
            ->orderBy('tanggal')
            ->limit(5)
            ->get();
        $returMenunggu = Retur::with('kasir')
            ->where('status', StatusRetur::MENUNGGU)
            ->orderBy('waktu')
            ->limit(5)
            ->get();

        return view('pemilik.dashboard', compact(
            'laporan',
            'pendingRetur',
            'pendingPenerimaan',
            'lowStockCount',
            'topProductsHarian',
            'topProductsMingguan',
            'topProductsBulanan',
            'penerimaanMenunggu',
            'returMenunggu'
        ));
    }
}