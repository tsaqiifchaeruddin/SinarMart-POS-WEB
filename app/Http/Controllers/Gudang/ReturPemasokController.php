<?php

namespace App\Http\Controllers\Gudang;

use App\Enums\StatusReturPemasok;
use App\Http\Controllers\Controller;
use App\Models\ReturPemasok;
use App\Services\ReturPemasokService;
use Illuminate\Http\Request;

class ReturPemasokController extends Controller
{
    public function __construct(protected ReturPemasokService $returPemasokService)
    {
    }

    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:MENUNGGU,DITERIMA',
        ]);

        $query = ReturPemasok::with('pemasok', 'barang', 'penerimaan')
            ->orderByRaw("CASE WHEN status = 'MENUNGGU' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('penerimaan_id')) {
            $query->where('penerimaan_id', $request->penerimaan_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', '%' . $search . '%')
                    ->orWhere('nama_barang', 'like', '%' . $search . '%')
                    ->orWhereHas('pemasok', fn ($pemasok) => $pemasok->where('nama', 'like', '%' . $search . '%'))
                    ->orWhereHas('penerimaan', fn ($penerimaan) => $penerimaan->where('nomor', 'like', '%' . $search . '%'));
            });
        }

        $returs = $query->paginate(20)->withQueryString();

        $stats = [
            'menunggu' => ReturPemasok::where('status', StatusReturPemasok::MENUNGGU)->count(),
            'selesai' => ReturPemasok::where('status', StatusReturPemasok::DITERIMA)->count(),
            'total' => ReturPemasok::count(),
        ];

        return view('gudang.retur-pemasok.index', compact('returs', 'stats'));
    }

    public function terima(Request $request, ReturPemasok $returPemasok)
    {
        if (! auth()->user()->isAdminGudang()) {
            abort(403, 'Hanya Admin Gudang yang dapat menerima penggantian retur pemasok.');
        }

        $data = $request->validate([
            'qty_terima' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:500',
        ]);

        try {
            $retur = $this->returPemasokService->terimaPenggantian(
                auth()->user(),
                $returPemasok->id,
                (int) $data['qty_terima'],
                $data['catatan'] ?? null
            );

            $pesan = $retur->status === StatusReturPemasok::DITERIMA
                ? 'Penggantian diterima. Stok ' . $retur->nama_barang . ' bertambah ' . $data['qty_terima'] . ' dan retur selesai.'
                : 'Penggantian sebagian diterima. Stok ' . $retur->nama_barang . ' bertambah ' . $data['qty_terima'] . '.';

            return back()->with('success', $pesan);
        } catch (\Exception $e) {
            return back()->withErrors(['qty_terima' => $e->getMessage()])->withInput();
        }
    }
}
