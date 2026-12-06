<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PesananPembelian;
use App\Models\DetailPesanan;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Enums\StatusPesanan;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $query = PesananPembelian::with('pemasok', 'details.barang');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nomor', 'like', '%' . $request->search . '%')
                    ->orWhereHas('pemasok', fn ($p) => $p->where('nama', 'like', '%' . $request->search . '%'));
            });
        }

        $pesanans = $query->orderBy('tanggal', 'desc')->paginate(20)->withQueryString();

        return view('gudang.pesanan.index', compact('pesanans'));
    }

    public function create()
    {
        $pemasoks = Pemasok::where('aktif', true)->orderBy('nama')->get();
        $barangs = Barang::where('aktif', true)->orderBy('nama')->get();
        $lowStock = Barang::where('aktif', true)
            ->whereRaw('stok <= stok_minimum')
            ->get();

        return view('gudang.pesanan.create', compact('pemasoks', 'barangs', 'lowStock'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pemasok_id' => 'required|exists:pemasok,id,aktif,1',
            'tanggal' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id,aktif,1|distinct',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.harga_beli' => 'required|integer|min:0',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $pesanan = PesananPembelian::create([
                'nomor' => $this->generateNomor(),
                'pemasok_id' => $request->pemasok_id,
                'tanggal' => $request->tanggal,
                'status' => StatusPesanan::DRAFT,
                'total' => 0,
            ]);

            $total = 0;
            $barangs = Barang::whereIn('id', collect($request->items)->pluck('barang_id'))->get()->keyBy('id');

            foreach ($request->items as $item) {
                $barang = $barangs->get($item['barang_id']);

                if (! $barang) {
                    continue;
                }

                $subtotal = (int) $item['qty'] * (int) $item['harga_beli'];
                $total += $subtotal;

                DetailPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'barang_id' => $barang->id,
                    'kode_barang' => $barang->kode,
                    'nama_barang' => $barang->nama,
                    'qty' => (int) $item['qty'],
                    'harga_beli' => (int) $item['harga_beli'],
                    'subtotal' => $subtotal,
                ]);
            }

            $pesanan->update(['total' => $total]);
        });

        return redirect()->route('gudang.pesanan.index')->with('success', 'Pesanan pembelian berhasil dibuat.');
    }

    public function show(PesananPembelian $pesanan)
    {
        $pesanan->load('pemasok', 'details.barang', 'penerimaan.pemasok');
        return view('gudang.pesanan.show', compact('pesanan'));
    }

    public function kirim(PesananPembelian $pesanan)
    {
        if ($pesanan->status !== StatusPesanan::DRAFT) {
            return back()->withErrors(['error' => 'Hanya pesanan berstatus draft yang dapat dikirim.']);
        }

        $pesanan->update(['status' => StatusPesanan::DIKIRIM]);

        return back()->with('success', 'Pesanan ' . $pesanan->nomor . ' ditandai sudah dikirim ke pemasok.');
    }

    public function batal(PesananPembelian $pesanan)
    {
        if (! in_array($pesanan->status, [StatusPesanan::DRAFT, StatusPesanan::DIKIRIM], true)) {
            return back()->withErrors(['error' => 'Pesanan ini tidak dapat dibatalkan.']);
        }

        if ($pesanan->penerimaan()->exists()) {
            throw ValidationException::withMessages(['error' => 'Pesanan sudah memiliki penerimaan dan tidak dapat dibatalkan.']);
        }

        $pesanan->update(['status' => StatusPesanan::BATAL]);

        return back()->with('success', 'Pesanan ' . $pesanan->nomor . ' dibatalkan.');
    }

    private function generateNomor(): string
    {
        return \App\Models\HarianCounter::nextNomor('PO');
    }
}
