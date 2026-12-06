<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\TransaksiService;
use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Enums\StatusBayar;
use App\Enums\MetodeBayar;
use App\Models\AuditLog;

class TransaksiController extends Controller
{
    protected TransaksiService $transaksiService;

    public function __construct(TransaksiService $transaksiService)
    {
        $this->transaksiService = $transaksiService;
    }

    public function index(Request $request)
    {
        $query = Transaksi::with('kasir', 'shift', 'details.barang', 'pembayaran')
            ->orderBy('waktu', 'desc');

        if ($request->filled('status')) {
            $query->where('status_bayar', $request->status);
        } else {
            $query->where('status_bayar', StatusBayar::LUNAS);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('waktu', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('waktu', '<=', $request->date_to);
        }

        if ($request->filled('kasir_id')) {
            $query->where('kasir_id', $request->kasir_id);
        }

        if ($request->filled('search')) {
            $query->where('nomor', 'like', '%' . $request->search . '%');
        }

        $transaksis = $query->paginate(20)->withQueryString();
        $kasirs = \App\Models\Pengguna::where('peran', \App\Enums\Peran::KASIR)->orderBy('nama')->get();

        foreach ($transaksis as $trx) {
            $trx->diduga_duplikat = $this->transaksiService->checkDuplicate($trx) !== null;
        }

        return view('pemilik.transaksi.index', compact('transaksis', 'kasirs'));
    }

    public function show(Transaksi $transaksi)
    {
        $transaksi->load('details.barang', 'pembayaran', 'kasir', 'shift');
        $duplikat = $this->transaksiService->checkDuplicate($transaksi);

        return view('pemilik.transaksi.show', compact('transaksi', 'duplikat'));
    }

    public function flagDuplikat(Request $request, Transaksi $transaksi)
    {
        $request->validate([
            'alasan' => 'required|string',
        ]);

        $duplikat = $this->transaksiService->checkDuplicate($transaksi);

        if (!$duplikat) {
            return back()->withErrors(['error' => 'Transaksi ini tidak terdeteksi sebagai duplikat.']);
        }

        $transaksi->update([
            'duplikat_ditandai' => true,
            'duplikat_alasan' => $request->alasan . ' (duplikat dari ' . $duplikat->nomor . ')',
        ]);

        AuditLog::create([
            'aktor' => auth()->user()->nama,
            'aksi' => 'TANDAI_DUPLIKAT',
            'detail' => $transaksi->nomor . ' ditandai duplikat dari ' . $duplikat->nomor . '. Alasan: ' . $request->alasan,
            'waktu' => now(),
        ]);

        return back()->with('success', 'Transaksi ditandai sebagai diduga duplikat.');
    }
}