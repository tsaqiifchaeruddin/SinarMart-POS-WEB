<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PenerimaanBarang;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\PembayaranPemasok;
use App\Models\PesananPembelian;
use App\Services\PenerimaanService;
use App\Enums\StatusPenerimaan;
use App\Enums\StatusPesanan;
use Illuminate\Support\Facades\DB;

class PenerimaanController extends Controller
{
    protected PenerimaanService $penerimaanService;

    public function __construct(PenerimaanService $penerimaanService)
    {
        $this->penerimaanService = $penerimaanService;
    }

    public function index(Request $request)
    {
        $query = PenerimaanBarang::with('pemasok', 'pesanan', 'details.barang', 'pembayaran');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nomor', 'like', '%' . $request->search . '%')
                    ->orWhere('faktur', 'like', '%' . $request->search . '%');
            });
        }

        $penerimaans = $query->orderBy('tanggal', 'desc')->paginate(20)->withQueryString();

        return view('gudang.penerimaan.index', compact('penerimaans'));
    }

    public function create(Request $request)
    {
        $pemasoks = Pemasok::where('aktif', true)->orderBy('nama')->get();
        $barangs = Barang::where('aktif', true)->orderBy('nama')->get();
        $pesanans = PesananPembelian::whereIn('status', [StatusPesanan::DRAFT, StatusPesanan::DIKIRIM])
            ->with('details.barang')
            ->orderBy('tanggal', 'desc')
            ->get();

        $sudahDiterima = collect();
        if ($pesanans->isNotEmpty()) {
            $sudahDiterima = DB::table('detail_penerimaan as dp')
                ->join('penerimaan_barang as pb', 'pb.id', '=', 'dp.penerimaan_id')
                ->whereIn('pb.pesanan_id', $pesanans->pluck('id'))
                ->whereIn('pb.status', [StatusPenerimaan::MENUNGGU->value, StatusPenerimaan::DISETUJUI->value])
                ->selectRaw('pb.pesanan_id, dp.barang_id, SUM(dp.qty_baik + dp.qty_rusak) as qty')
                ->groupBy('pb.pesanan_id', 'dp.barang_id')
                ->get()
                ->groupBy('pesanan_id')
                ->map(fn ($items) => $items->pluck('qty', 'barang_id'));
        }

        $pesananData = $pesanans->mapWithKeys(function ($pesanan) use ($sudahDiterima) {
            $items = $pesanan->details
                ->map(function ($detail) use ($pesanan, $sudahDiterima) {
                    $sisa = max(0, (int) $detail->qty - (int) ($sudahDiterima[$pesanan->id][$detail->barang_id] ?? 0));

                    if ($sisa <= 0) {
                        return null;
                    }

                    return [
                        'barang_id' => $detail->barang_id,
                        'qty_faktur' => $sisa,
                        'qty_baik' => $sisa,
                        'qty_rusak' => 0,
                        'harga_beli' => $detail->harga_beli,
                    ];
                })
                ->filter()
                ->values();

            return $items->isEmpty() ? [] : [
                $pesanan->id => [
                    'pemasok_id' => $pesanan->pemasok_id,
                    'items' => $items,
                ],
            ];
        });

        // Sembunyikan PO yang seluruh barangnya sudah tercatat diterima.
        $pesanans = $pesanans->filter(fn ($pesanan) => $pesananData->has($pesanan->id))->values();

        $pesananId = $request->filled('pesanan_id')
            ? $request->pesanan_id
            : old('pesanan_id');

        $selectedPesanan = $pesananId
            ? $pesanans->firstWhere('id', (int) $pesananId)
            : null;

        return view('gudang.penerimaan.create', compact('pemasoks', 'barangs', 'pesanans', 'pesananData', 'selectedPesanan'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pesanan_id' => 'nullable|exists:pesanan_pembelian,id',
            'pemasok_id' => 'required|exists:pemasok,id',
            'faktur' => 'required|string|max:100|unique:penerimaan_barang,faktur',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id|distinct',
            'items.*.qty_faktur' => 'required|integer|min:1',
            'items.*.qty_baik' => 'required|integer|min:0',
            'items.*.qty_rusak' => 'required|integer|min:0',
            'items.*.harga_beli' => 'required|integer|min:0',
        ]);

        foreach ($request->items as $item) {
            if ($item['qty_baik'] + $item['qty_rusak'] <= 0) {
                return back()->withErrors(['items' => 'Setiap barang harus memiliki jumlah baik atau rusak lebih dari 0.'])->withInput();
            }

            if ($item['qty_baik'] + $item['qty_rusak'] > $item['qty_faktur']) {
                return back()->withErrors(['items' => 'Jumlah baik + rusak tidak boleh melebihi qty faktur.'])->withInput();
            }
        }

        try {
            $data = $request->only(['pesanan_id', 'pemasok_id', 'faktur', 'tanggal', 'catatan']);
            $data['items'] = $request->items;

            $this->penerimaanService->create($data);

            return redirect()->route('gudang.penerimaan.index')->with('success', 'Penerimaan barang berhasil dicatat. Menunggu verifikasi Pemilik.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(PenerimaanBarang $penerimaan)
    {
        $penerimaan->load('pemasok', 'pesanan', 'details.barang', 'pembayaran', 'returPemasok.barang');
        return view('gudang.penerimaan.show', compact('penerimaan'));
    }

    public function catatPembayaran(Request $request, PenerimaanBarang $penerimaan)
    {
        $data = $request->validate([
            'tipe' => 'required|in:TUNAI,HUTANG',
            'jumlah' => 'required|integer|min:1',
            'jatuh_tempo' => 'nullable|date|after_or_equal:today',
        ]);

        try {
            $this->penerimaanService->catatPembayaran(auth()->user(), $penerimaan, $data);

            return back()->with('success', 'Pembayaran pemasok berhasil dicatat.');
        } catch (\Exception $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()])->withInput();
        }
    }

    public function lunasiPembayaran(PenerimaanBarang $penerimaan, PembayaranPemasok $pembayaran)
    {
        try {
            $this->penerimaanService->lunasiPembayaran(auth()->user(), $penerimaan, $pembayaran);

            return back()->with('success', 'Hutang pemasok berhasil ditandai lunas.');
        } catch (\Exception $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }
    }
}
