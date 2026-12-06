<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\StatusBayar;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ShiftException;
use App\Exceptions\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Transaksi;
use App\Services\StrukService;
use App\Services\TransaksiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TransaksiController extends Controller
{
    public function __construct(
        protected TransaksiService $transaksiService,
        protected StrukService $strukService
    ) {
    }

    public function create()
    {
        try {
            $transaksi = $this->transaksiService->keranjangAktif(auth()->user());
        } catch (ShiftException $e) {
            return redirect()->route('kasir.shift.buka.form')->with('error', $e->getMessage());
        }

        $barangs = Barang::where('aktif', true)
            ->where('harga_jual', '>', 0)
            ->where('stok', '>', 0)
            ->orderBy('nama')
            ->get();

        $transaksi->load('details');

        return view('kasir.transaksi.create', compact('transaksi', 'barangs'));
    }

    public function store(Request $request)
    {
        try {
            $transaksi = $this->transaksiService->keranjangAktif(auth()->user());

            return response()->json(['transaksi_id' => $transaksi->id]);
        } catch (ShiftException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function addItem(Request $request, Transaksi $transaksi)
    {
        $this->authorizeEditable($transaksi);

        $request->validate([
            'barang_id' => 'required|exists:barang,id',
            'qty' => 'required|integer|min:1',
        ]);

        try {
            $barang = Barang::findOrFail($request->barang_id);
            $this->transaksiService->tambahBarang($transaksi, $barang, (int) $request->qty);

            return response()->json($this->payload($transaksi));
        } catch (ValidationException|InsufficientStockException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function updateItem(Request $request, Transaksi $transaksi, $barangId)
    {
        $this->authorizeEditable($transaksi);

        $request->validate([
            'qty' => 'required|integer|min:0|max:9999',
        ]);

        try {
            if ((int) $request->qty === 0) {
                $this->transaksiService->batalkanItem($transaksi, (int) $barangId);
            } else {
                $barang = Barang::findOrFail($barangId);
                $this->transaksiService->ubahQty($transaksi, $barang, (int) $request->qty);
            }

            return response()->json($this->payload($transaksi));
        } catch (ValidationException|InsufficientStockException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function removeItem(Transaksi $transaksi, $barangId)
    {
        $this->authorizeEditable($transaksi);

        try {
            $this->transaksiService->batalkanItem($transaksi, (int) $barangId);

            return response()->json($this->payload($transaksi));
        } catch (ValidationException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function applyDiscount(Request $request, Transaksi $transaksi)
    {
        $this->authorizeEditable($transaksi);

        $request->validate([
            'diskon_manual' => 'required|integer|min:0',
            'owner_username' => 'required|string',
            'owner_password' => 'required|string',
            'alasan' => 'required|string|max:255',
        ]);

        try {
            $owner = Pengguna::where('username', $request->owner_username)->first();

            if (! $owner || ! $owner->isPemilik() || ! $owner->aktif
                || ! Hash::check($request->owner_password, $owner->password)) {
                return response()->json(['error' => 'Username/password Pemilik tidak valid.'], 401);
            }

            $transaksi->refresh();

            $maxDiskon = $transaksi->subtotal - $transaksi->diskon_otomatis;

            if ((int) $request->diskon_manual > $maxDiskon) {
                return response()->json(['error' => 'Diskon manual melebihi nilai belanja.'], 400);
            }

            $this->transaksiService->terapkanDiskon(
                $transaksi,
                $this->transaksiService->getPajakPersen(),
                (int) $request->diskon_manual
            );

            $transaksi->update([
                'diskon_manual_oleh' => $owner->username,
                'diskon_manual_alasan' => $request->alasan,
            ]);

            return response()->json($this->payload($transaksi));
        } catch (ValidationException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function bayarForm(Transaksi $transaksi)
    {
        $this->authorizeEditable($transaksi);

        if ($transaksi->details()->count() === 0) {
            return redirect()->route('kasir.transaksi.create')->with('error', 'Keranjang kosong.');
        }

        $transaksi->load('details.barang');
        $pajakPersen = $this->transaksiService->getPajakPersen();

        $offlinePayload = [
            'transaksi_id' => $transaksi->id,
            'nomor' => $transaksi->nomor,
            'tanggal' => now()->format('d/m/Y H:i'),
            'kasir' => auth()->user()->nama,
            'namaToko' => Pengaturan::getNamaToko(),
            'alamat' => array_values(array_filter([
                Pengaturan::getValue('toko.alamat1', 'Jl. Melati Raya No. 45'),
                Pengaturan::getValue('toko.alamat2', 'Jurangmangu Timur, Pondok Aren'),
                Pengaturan::getValue('toko.alamat3', 'Tangerang Selatan 15222'),
            ])),
            'items' => $transaksi->details->map(fn ($detail) => [
                'nama' => $detail->nama_barang,
                'qty' => $detail->qty,
                'harga' => $detail->harga_jual,
                'jumlah' => $detail->subtotal,
            ])->values(),
            'subtotal' => $transaksi->subtotal,
            'diskonOtomatis' => $transaksi->diskon_otomatis,
            'diskonManual' => $transaksi->diskon_manual,
            'pajakNominal' => $transaksi->pajak_nominal,
            'pajakPersen' => (float) $transaksi->pajak_persen,
            'total' => $transaksi->total,
            'footer' => Pengaturan::getFooter(),
        ];

        return view('kasir.transaksi.bayar', compact('transaksi', 'pajakPersen', 'offlinePayload'));
    }

    public function bayar(Request $request, Transaksi $transaksi)
    {
        $this->authorizeEditable($transaksi);
        $this->validatePayment($request);

        try {
            $this->transaksiService->bayar($transaksi->fresh(), auth()->user(), $this->paymentData($request));

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'transaksi_id' => $transaksi->id,
                    'struk_url' => route('kasir.transaksi.struk', $transaksi->id),
                ]);
            }

            return redirect()->route('kasir.transaksi.struk', $transaksi->id)
                ->with('success', 'Pembayaran berhasil.');
        } catch (ValidationException|InvalidPaymentException|InsufficientStockException|NotFoundException|ShiftException|\App\Exceptions\ImmutableTransactionException $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['metode' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Finalisasi transaksi yang sebelumnya diantrekan di browser saat jaringan putus.
     * Endpoint ini idempoten: permintaan ulang untuk transaksi yang sudah lunas
     * hanya mengembalikan struk yang sama tanpa menambah stok atau pembayaran lagi.
     */
    public function syncOffline(Request $request, Transaksi $transaksi)
    {
        $this->authorizeOwner($transaksi);

        if ($transaksi->status_bayar === StatusBayar::LUNAS) {
            return response()->json([
                'success' => true,
                'already_synced' => true,
                'transaksi_id' => $transaksi->id,
                'struk_url' => route('kasir.transaksi.struk', $transaksi->id),
            ]);
        }

        if ($transaksi->status_bayar !== StatusBayar::PENDING) {
            return response()->json(['error' => 'Transaksi sudah dibatalkan dan tidak dapat disinkronkan.'], 409);
        }

        $this->validatePayment($request);

        try {
            $this->transaksiService->bayar($transaksi->fresh(), auth()->user(), $this->paymentData($request));

            return response()->json([
                'success' => true,
                'transaksi_id' => $transaksi->id,
                'struk_url' => route('kasir.transaksi.struk', $transaksi->id),
            ]);
        } catch (ValidationException|InvalidPaymentException|InsufficientStockException|NotFoundException|ShiftException|\App\Exceptions\ImmutableTransactionException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function struk(Transaksi $transaksi)
    {
        $this->authorizeOwner($transaksi);

        $data = $this->strukService->buatData($transaksi->load('details', 'pembayaran', 'kasir'));

        return view('kasir.transaksi.struk', compact('transaksi', 'data'));
    }

    public function printStruk(Transaksi $transaksi, $salinan = 0)
    {
        $this->authorizeOwner($transaksi);

        $salinan = (int) $salinan;
        $data = $this->strukService->buatData(
            $transaksi->load('details', 'pembayaran', 'kasir'),
            $salinan > 0,
            $salinan
        );

        $this->strukService->catatCetak($transaksi, $salinan > 0, auth()->user()->nama);

        return view('kasir.transaksi.struk-print', compact('data'));
    }

    public function batalkan(Transaksi $transaksi)
    {
        $this->authorizeEditable($transaksi);

        $this->transaksiService->batalkan($transaksi);

        return redirect()->route('kasir.transaksi.create')->with('success', 'Transaksi dibatalkan.');
    }

    public function searchBarang(Request $request)
    {
        $keyword = trim((string) $request->query('q', ''));

        if ($keyword === '') {
            return response()->json([]);
        }

        $barangs = Barang::where('aktif', true)
            ->where('harga_jual', '>', 0)
            ->where('stok', '>', 0)
            ->where(function ($query) use ($keyword) {
                $query->where('nama', 'like', '%' . $keyword . '%')
                    ->orWhere('kode', 'like', '%' . $keyword . '%')
                    ->orWhere('barcode', 'like', '%' . $keyword . '%');
            })
            ->orderBy('nama')
            ->limit(20)
            ->get(['id', 'kode', 'barcode', 'nama', 'satuan', 'harga_jual', 'stok']);

        return response()->json($barangs);
    }

    private function validatePayment(Request $request): void
    {
        $request->validate([
            'metode' => 'required|in:TUNAI,QRIS,TRANSFER',
            'uang_diterima' => 'required_if:metode,TUNAI|integer|min:0',
            'nominal' => 'required_if:metode,QRIS,TRANSFER|integer|min:0',
            'referensi' => 'nullable|string|max:100',
        ]);
    }

    private function paymentData(Request $request): array
    {
        return [
            'metode' => $request->metode,
            'uang_diterima' => (int) ($request->uang_diterima ?? 0),
            'nominal' => (int) ($request->nominal ?? 0),
            'referensi' => $request->referensi,
        ];
    }

    private function payload(Transaksi $transaksi): array
    {
        $transaksi = $transaksi->fresh(['details']);

        return [
            'success' => true,
            'transaksi' => $transaksi,
            'subtotal' => $transaksi->subtotal,
            'diskon_otomatis' => $transaksi->diskon_otomatis,
            'diskon_manual' => $transaksi->diskon_manual,
            'pajak_nominal' => $transaksi->pajak_nominal,
            'total' => $transaksi->total,
        ];
    }

    private function authorizeOwner(Transaksi $transaksi): void
    {
        if ($transaksi->kasir_id !== auth()->id() && ! auth()->user()->isPemilik()) {
            abort(403, 'Transaksi ini bukan milik Anda.');
        }
    }

    private function authorizeEditable(Transaksi $transaksi): void
    {
        $this->authorizeOwner($transaksi);

        if ($transaksi->status_bayar !== StatusBayar::PENDING) {
            abort(403, 'Transaksi sudah diproses dan tidak dapat diubah.');
        }
    }
}
