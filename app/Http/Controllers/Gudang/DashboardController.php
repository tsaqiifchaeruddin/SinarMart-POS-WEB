<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\PenerimaanBarang;
use App\Models\PesananPembelian;
use App\Models\Pemasok;
use App\Models\ReturPemasok;
use App\Enums\StatusPenerimaan;
use App\Enums\StatusPesanan;
use App\Enums\StatusReturPemasok;

class DashboardController extends Controller
{
    public function index()
    {
        $lowStock = Barang::where('aktif', true)
            ->whereRaw('stok <= stok_minimum')
            ->with('kategori')
            ->orderBy('stok')
            ->get();

        $pendingPenerimaan = PenerimaanBarang::where('status', StatusPenerimaan::MENUNGGU)
            ->with('pemasok', 'details.barang')
            ->orderBy('tanggal')
            ->get();

        $stats = [
            'total_barang' => Barang::where('aktif', true)->count(),
            'stok_menipis' => $lowStock->count(),
            'penerimaan_menunggu' => $pendingPenerimaan->count(),
            'pesanan_draft' => PesananPembelian::where('status', StatusPesanan::DRAFT)->count(),
            'pemasok_aktif' => Pemasok::where('aktif', true)->count(),
            'retur_pemasok_menunggu' => ReturPemasok::where('status', StatusReturPemasok::MENUNGGU)->count(),
        ];

        return view('gudang.dashboard', compact('lowStock', 'pendingPenerimaan', 'stats'));
    }
}