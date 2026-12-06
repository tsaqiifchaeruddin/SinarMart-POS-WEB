<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ReturService;
use App\Models\Transaksi;
use App\Models\Retur;
use App\Models\Pengguna;
use App\Enums\StatusRetur;
use App\Enums\KondisiBarang;
use App\Exceptions\ValidationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ReturnException;

class ReturController extends Controller
{
    protected ReturService $returService;

    public function __construct(ReturService $returService)
    {
        $this->returService = $returService;
    }

    public function create()
    {
        $transaksis = Transaksi::where('kasir_id', auth()->id())
            ->where('status_bayar', 'LUNAS')
            ->where('waktu', '>=', now()->subHours(48))
            ->with('details.barang')
            ->orderBy('waktu', 'desc')
            ->get();

        $returs = Retur::where('kasir_id', auth()->id())
            ->with('transaksi')
            ->orderBy('waktu', 'desc')
            ->limit(10)
            ->get();

        return view('kasir.retur.create', compact('transaksis', 'returs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'transaksi_id' => 'required|exists:transaksi,id',
            'alasan' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id|distinct',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.kondisi' => 'required|in:BAIK,RUSAK',
        ]);

        try {
            $lines = $request->items;
            $retur = $this->returService->ajukan(
                auth()->user(),
                Transaksi::findOrFail($request->transaksi_id)->nomor,
                $lines,
                $request->alasan
            );

            return redirect()->route('kasir.retur.create')
                ->with('success', 'Pengajuan retur ' . $retur->nomor . ' berhasil dikirim. Menunggu persetujuan Pemilik.');
        } catch (ValidationException|NotFoundException|ReturnException $e) {
            return back()->withErrors(['alasan' => $e->getMessage()])->withInput();
        }
    }
}