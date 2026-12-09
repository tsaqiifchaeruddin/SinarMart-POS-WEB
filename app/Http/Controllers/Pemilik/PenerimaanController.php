<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\PenerimaanService;
use App\Models\PenerimaanBarang;
use App\Enums\StatusPenerimaan;

class PenerimaanController extends Controller
{
    protected PenerimaanService $penerimaanService;

    public function __construct(PenerimaanService $penerimaanService)
    {
        $this->penerimaanService = $penerimaanService;
    }

    public function index()
    {
        $penerimaans = PenerimaanBarang::with('pemasok', 'details.barang')
            ->orderBy('tanggal', 'desc')
            ->paginate(20);

        return view('pemilik.penerimaan.index', compact('penerimaans'));
    }

    public function show(PenerimaanBarang $penerimaan)
    {
        $penerimaan->load('pemasok', 'pesanan', 'details.barang', 'pembayaran', 'returPemasok.barang');
        return view('pemilik.penerimaan.show', compact('penerimaan'));
    }

    public function verifikasi(Request $request, PenerimaanBarang $penerimaan)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'catatan' => ['nullable', 'string', 'max:500', 'required_if:action,reject'],
        ]);

        if ($penerimaan->status !== StatusPenerimaan::MENUNGGU) {
            return back()->withErrors(['error' => 'Penerimaan ini sudah diproses.']);
        }

        try {
            if ($request->action === 'approve') {
                $this->penerimaanService->verifikasi(auth()->user(), $penerimaan->id);
                return back()->with('success', 'Penerimaan ' . $penerimaan->nomor . ' disetujui. Stok diperbarui.');
            } else {
                $this->penerimaanService->tolak(auth()->user(), $penerimaan->id, $request->catatan);
                return back()->with('success', 'Penerimaan ' . $penerimaan->nomor . ' ditolak.');
            }
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}