<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ReturService;
use App\Models\Retur;
use App\Enums\StatusRetur;

class ReturController extends Controller
{
    protected ReturService $returService;

    public function __construct(ReturService $returService)
    {
        $this->returService = $returService;
    }

    public function index(Request $request)
    {
        $query = Retur::with('transaksi', 'kasir', 'details.barang')
            ->orderBy('waktu', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nomor', 'like', '%' . $request->search . '%')
                    ->orWhere('trx_nomor', 'like', '%' . $request->search . '%');
            });
        }

        $returs = $query->paginate(20)->withQueryString();

        return view('pemilik.retur.index', compact('returs'));
    }

    public function show(Retur $retur)
    {
        $retur->load('transaksi', 'kasir', 'details.barang');
        return view('pemilik.retur.show', compact('retur'));
    }

    public function setujui(Retur $retur)
    {
        if ($retur->status !== StatusRetur::MENUNGGU) {
            return back()->withErrors(['error' => 'Retur ini sudah diproses.']);
        }

        try {
            $this->returService->setujui(auth()->user(), $retur->id);
            return back()->with('success', 'Retur ' . $retur->nomor . ' disetujui. Stok diperbarui.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function tolak(Request $request, Retur $retur)
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        if ($retur->status !== StatusRetur::MENUNGGU) {
            return back()->withErrors(['error' => 'Retur ini sudah diproses.']);
        }

        try {
            $this->returService->tolak(auth()->user(), $retur->id, $request->catatan);
            return back()->with('success', 'Retur ' . $retur->nomor . ' ditolak.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}