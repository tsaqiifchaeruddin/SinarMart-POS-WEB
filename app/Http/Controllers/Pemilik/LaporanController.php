<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\LaporanService;
use App\Models\Transaksi;
use App\Models\Barang;

class LaporanController extends Controller
{
    protected LaporanService $laporanService;

    public function __construct(LaporanService $laporanService)
    {
        $this->laporanService = $laporanService;
    }

    public function index(Request $request)
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $mulai = $request->date_from ? \Carbon\Carbon::parse($request->date_from)->startOfDay() : now()->startOfDay();
        $selesai = $request->date_to ? \Carbon\Carbon::parse($request->date_to)->endOfDay() : now()->endOfDay();

        $laporan = $this->laporanService->laporan($mulai, $selesai);

        return view('pemilik.laporan.index', [
            'laporan' => $laporan,
            'dateFrom' => $mulai,
            'dateTo' => $selesai,
        ]);
    }

    public function produkTerlaris(Request $request)
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'period' => ['nullable', 'in:harian,mingguan,bulanan'],
        ]);

        $period = $request->period ?: 'harian';

        $dateFrom = match (true) {
            $request->filled('date_from') => \Carbon\Carbon::parse($request->date_from)->startOfDay(),
            $period === 'mingguan' => now()->startOfWeek(),
            $period === 'bulanan' => now()->startOfMonth(),
            default => now()->startOfDay(),
        };

        $dateTo = $request->date_to ? \Carbon\Carbon::parse($request->date_to)->endOfDay() : now()->endOfDay();

        $produk = $this->laporanService->getTopProducts(
            $dateFrom->format('Y-m-d H:i:s'),
            $dateTo->format('Y-m-d H:i:s'),
            50
        );

        return view('pemilik.laporan.produk-terlaris', compact('produk', 'dateFrom', 'dateTo', 'period'));
    }
}