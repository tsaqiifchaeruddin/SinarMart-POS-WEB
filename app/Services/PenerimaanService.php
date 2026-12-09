<?php

namespace App\Services;

use App\Enums\StatusPenerimaan;
use App\Enums\StatusPesanan;
use App\Enums\StatusReturPemasok;
use App\Enums\TipePembayaranPemasok;
use App\Exceptions\AccessDeniedException;
use App\Exceptions\ValidationException;
use App\Models\AuditLog;
use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\HargaLog;
use App\Models\PembayaranPemasok;
use App\Models\PenerimaanBarang;
use App\Models\PenyesuaianStok;
use App\Models\Pengguna;
use App\Models\PesananPembelian;
use App\Models\ReturPemasok;
use Illuminate\Support\Facades\DB;

class PenerimaanService
{
    public function create(array $data): PenerimaanBarang
    {
        if (empty($data['items'] ?? [])) {
            throw new ValidationException('Minimal satu barang harus diterima.');
        }

        $barangIds = array_map(
            fn ($item) => (int) ($item['barang_id'] ?? 0),
            $data['items']
        );

        if (count($barangIds) !== count(array_unique($barangIds))) {
            throw new ValidationException('Satu barang hanya boleh muncul satu kali dalam rincian penerimaan.');
        }

        if (PenerimaanBarang::where('faktur', $data['faktur'] ?? '')->exists()) {
            throw new ValidationException('Nomor faktur penerimaan sudah digunakan.');
        }

        return DB::transaction(function () use ($data) {
            $pesanan = null;

            if (! empty($data['pesanan_id'])) {
                $pesanan = PesananPembelian::whereKey($data['pesanan_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $pesanan) {
                    throw new ValidationException('Pesanan pembelian tidak ditemukan.');
                }

                if (! in_array($pesanan->status, [StatusPesanan::DRAFT, StatusPesanan::DIKIRIM], true)) {
                    throw new ValidationException('Pesanan pembelian ini sudah selesai atau dibatalkan.');
                }

                if ((int) $pesanan->pemasok_id !== (int) $data['pemasok_id']) {
                    throw new ValidationException('Pemasok penerimaan harus sama dengan pemasok pada pesanan pembelian.');
                }

                $pesanan->load('details');

                $sudahDiterima = DetailPenerimaan::whereHas('penerimaan', function ($query) use ($pesanan) {
                    $query->where('pesanan_id', $pesanan->id)
                        ->whereIn('status', [StatusPenerimaan::MENUNGGU, StatusPenerimaan::DISETUJUI]);
                })
                    ->selectRaw('barang_id, SUM(qty_baik + qty_rusak) as qty')
                    ->groupBy('barang_id')
                    ->pluck('qty', 'barang_id');

                foreach ($data['items'] as $item) {
                    $detailPesanan = $pesanan->details->firstWhere('barang_id', (int) ($item['barang_id'] ?? 0));

                    if (! $detailPesanan) {
                        throw new ValidationException('Ada barang pada penerimaan yang tidak termasuk dalam pesanan pembelian.');
                    }

                    $qtyFaktur = (int) ($item['qty_faktur'] ?? 0);
                    $sisa = max(0, (int) $detailPesanan->qty - (int) ($sudahDiterima[$detailPesanan->barang_id] ?? 0));

                    if ($qtyFaktur > $sisa) {
                        throw new ValidationException(
                            "Qty faktur {$detailPesanan->nama_barang} melebihi sisa pesanan yang belum diterima ({$sisa})."
                        );
                    }
                }
            }

            $penerimaan = PenerimaanBarang::create([
                'nomor' => $this->generateNomor(),
                'pesanan_id' => $data['pesanan_id'] ?? null,
                'pemasok_id' => $data['pemasok_id'],
                'faktur' => $data['faktur'],
                'tanggal' => $data['tanggal'] ?? now()->toDateString(),
                'status' => StatusPenerimaan::MENUNGGU,
                'catatan' => $data['catatan'] ?? null,
            ]);

            if ($pesanan) {
                $pesanan->update(['status' => StatusPesanan::DIKIRIM]);
            }

            foreach ($data['items'] as $item) {
                $barang = Barang::find($item['barang_id'] ?? null);

                if (! $barang) {
                    throw new ValidationException('Barang pada rincian penerimaan tidak ditemukan.');
                }

                $qtyFaktur = (int) ($item['qty_faktur'] ?? 0);
                $qtyBaik = (int) ($item['qty_baik'] ?? 0);
                $qtyRusak = (int) ($item['qty_rusak'] ?? 0);

                if ($qtyFaktur <= 0) {
                    throw new ValidationException("Qty faktur {$barang->nama} harus lebih dari 0.");
                }

                if ($qtyBaik < 0 || $qtyRusak < 0) {
                    throw new ValidationException('Qty penerimaan tidak boleh negatif.');
                }

                if ($qtyBaik + $qtyRusak <= 0) {
                    throw new ValidationException("Jumlah barang diterima {$barang->nama} harus lebih dari 0.");
                }

                if ($qtyBaik + $qtyRusak > $qtyFaktur) {
                    throw new ValidationException(
                        "Jumlah baik + rusak {$barang->nama} tidak boleh melebihi qty faktur."
                    );
                }

                DetailPenerimaan::create([
                    'penerimaan_id' => $penerimaan->id,
                    'barang_id' => $barang->id,
                    'kode_barang' => $barang->kode,
                    'nama_barang' => $barang->nama,
                    'qty_faktur' => $qtyFaktur,
                    'qty_baik' => $qtyBaik,
                    'qty_rusak' => $qtyRusak,
                    'harga_beli' => (int) ($item['harga_beli'] ?? $barang->harga_beli),
                ]);
            }

            return $penerimaan;
        });
    }

    public function verifikasi(Pengguna $pemilik, int $penerimaanId): PenerimaanBarang
    {
        if (! $pemilik->isPemilik()) {
            throw new AccessDeniedException('Hanya Pemilik yang dapat memverifikasi penerimaan.');
        }

        return DB::transaction(function () use ($pemilik, $penerimaanId) {
            $penerimaan = PenerimaanBarang::whereKey($penerimaanId)
                ->lockForUpdate()
                ->firstOrFail();

            $penerimaan->load('details');

            if ($penerimaan->status !== StatusPenerimaan::MENUNGGU) {
                throw new ValidationException('Penerimaan ini sudah diproses.');
            }

            foreach ($penerimaan->details as $detail) {
                $barang = Barang::whereKey($detail->barang_id)->lockForUpdate()->firstOrFail();

                if ($detail->qty_baik > 0) {
                    $stokLama = $barang->stok;
                    $barang->tambahStok($detail->qty_baik);

                    PenyesuaianStok::create([
                        'barang_id' => $barang->id,
                        'stok_lama' => $stokLama,
                        'stok_baru' => $barang->stok,
                        'alasan' => 'Penerimaan barang ' . $penerimaan->nomor,
                        'oleh' => $pemilik->nama,
                        'waktu' => now(),
                    ]);
                }

                if ($detail->harga_beli > 0 && $barang->harga_beli !== $detail->harga_beli) {
                    HargaLog::create([
                        'barang_id' => $barang->id,
                        'harga_beli_lama' => $barang->harga_beli,
                        'harga_beli_baru' => $detail->harga_beli,
                        'harga_jual_lama' => $barang->harga_jual,
                        'harga_jual_baru' => $barang->harga_jual,
                        'diubah_oleh' => $pemilik->nama,
                        'alasan' => 'Verifikasi penerimaan ' . $penerimaan->nomor,
                        'waktu' => now(),
                    ]);

                    $barang->update(['harga_beli' => $detail->harga_beli]);
                }

                if ($detail->qty_rusak > 0) {
                    // Barang rusak tidak masuk stok. Qty tersebut dicatat sebagai
                    // klaim retur ke pemasok dan stok baru bertambah ketika
                    // penggantian barang baik diterima Admin Gudang.
                    $returPemasok = ReturPemasok::create([
                        'nomor' => ReturPemasok::generateNomor(),
                        'penerimaan_id' => $penerimaan->id,
                        'detail_penerimaan_id' => $detail->id,
                        'pemasok_id' => $penerimaan->pemasok_id,
                        'barang_id' => $barang->id,
                        'kode_barang' => $detail->kode_barang,
                        'nama_barang' => $detail->nama_barang,
                        'qty' => $detail->qty_rusak,
                        'qty_diterima' => 0,
                        'harga_beli' => $detail->harga_beli,
                        'status' => StatusReturPemasok::MENUNGGU,
                    ]);

                    AuditLog::create([
                        'aktor' => $pemilik->nama,
                        'aksi' => 'RETUR_PEMASOK_DIBUAT',
                        'detail' => $returPemasok->nomor . ' ' . $detail->nama_barang . ' x' . $detail->qty_rusak
                            . ' dari penerimaan ' . $penerimaan->nomor,
                        'waktu' => now(),
                    ]);
                }
            }

            $penerimaan->verifikasi($pemilik->nama);

            if ($penerimaan->pesanan_id) {
                $pesanan = $penerimaan->pesanan()->with('details')->first();

                // PO baru selesai jika seluruh qty pesanan sudah diterima
                // (baik maupun rusak) dari penerimaan yang disetujui.
                $diterima = DetailPenerimaan::whereHas('penerimaan', function ($query) use ($pesanan) {
                    $query->where('pesanan_id', $pesanan->id)
                        ->where('status', StatusPenerimaan::DISETUJUI);
                })
                    ->selectRaw('barang_id, SUM(qty_baik + qty_rusak) as qty')
                    ->groupBy('barang_id')
                    ->pluck('qty', 'barang_id');

                $lengkap = $pesanan->details->every(
                    fn ($detail) => (int) ($diterima[$detail->barang_id] ?? 0) >= (int) $detail->qty
                );

                $pesanan->update([
                    'status' => $lengkap ? StatusPesanan::DITERIMA : StatusPesanan::DIKIRIM,
                ]);
            }

            AuditLog::create([
                'aktor' => $pemilik->nama,
                'aksi' => 'VERIFIKASI_PENERIMAAN',
                'detail' => $penerimaan->nomor,
                'waktu' => now(),
            ]);

            return $penerimaan;
        });
    }

    public function tolak(Pengguna $pemilik, int $penerimaanId, ?string $catatan = null): PenerimaanBarang
    {
        if (! $pemilik->isPemilik()) {
            throw new AccessDeniedException('Hanya Pemilik yang dapat menolak penerimaan.');
        }

        return DB::transaction(function () use ($pemilik, $penerimaanId, $catatan) {
            $penerimaan = PenerimaanBarang::whereKey($penerimaanId)->lockForUpdate()->firstOrFail();

            if ($penerimaan->status !== StatusPenerimaan::MENUNGGU) {
                throw new ValidationException('Penerimaan ini sudah diproses.');
            }

            $penerimaan->tolak($pemilik->nama, $catatan);

            AuditLog::create([
                'aktor' => $pemilik->nama,
                'aksi' => 'TOLAK_PENERIMAAN',
                'detail' => $penerimaan->nomor . ($catatan ? ' — ' . $catatan : ''),
                'waktu' => now(),
            ]);

            return $penerimaan;
        });
    }

    public function catatPembayaran(Pengguna $pengguna, PenerimaanBarang $penerimaan, array $data): PembayaranPemasok
    {
        return DB::transaction(function () use ($pengguna, $penerimaan, $data) {
            $penerimaan = PenerimaanBarang::whereKey($penerimaan->id)
                ->lockForUpdate()
                ->firstOrFail();
            $penerimaan->load('details', 'pembayaran');

            if ($penerimaan->status !== StatusPenerimaan::DISETUJUI) {
                throw new ValidationException('Pembayaran hanya dapat dicatat setelah penerimaan disetujui.');
            }

            $tipe = TipePembayaranPemasok::tryFrom((string) ($data['tipe'] ?? ''));

            if (! $tipe) {
                throw new ValidationException('Tipe pembayaran pemasok tidak valid.');
            }

            $jumlah = (int) ($data['jumlah'] ?? 0);
            $sisa = $penerimaan->sisaPembayaran();

            if ($jumlah <= 0) {
                throw new ValidationException('Jumlah pembayaran harus lebih dari 0.');
            }

            if ($jumlah > $sisa) {
                throw new ValidationException('Jumlah pembayaran melebihi sisa tagihan (Rp' . number_format($sisa, 0, ',', '.') . ').');
            }

            if ($tipe === TipePembayaranPemasok::HUTANG && blank($data['jatuh_tempo'] ?? null)) {
                throw new ValidationException('Tanggal jatuh tempo wajib diisi untuk pembayaran hutang.');
            }

            $pembayaran = PembayaranPemasok::create([
                'penerimaan_id' => $penerimaan->id,
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'jatuh_tempo' => $tipe === TipePembayaranPemasok::HUTANG ? $data['jatuh_tempo'] : null,
                'status' => $tipe === TipePembayaranPemasok::TUNAI ? 'LUNAS' : 'MENUNGGU',
                'waktu' => now(),
            ]);

            AuditLog::create([
                'aktor' => $pengguna->nama,
                'aksi' => 'BAYAR_PEMASOK',
                'detail' => $penerimaan->nomor . ' — ' . $tipe->value . ' Rp' . number_format($jumlah, 0, ',', '.'),
                'waktu' => now(),
            ]);

            return $pembayaran;
        });
    }

    public function lunasiPembayaran(Pengguna $pengguna, PenerimaanBarang $penerimaan, PembayaranPemasok $pembayaran): PembayaranPemasok
    {
        return DB::transaction(function () use ($pengguna, $penerimaan, $pembayaran) {
            $pembayaran = PembayaranPemasok::whereKey($pembayaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $pembayaran->penerimaan_id !== (int) $penerimaan->id) {
                throw new ValidationException('Pembayaran tidak terkait dengan penerimaan ini.');
            }

            if ($pembayaran->tipe !== TipePembayaranPemasok::HUTANG) {
                throw new ValidationException('Hanya pembayaran hutang yang dapat dilunasi.');
            }

            if ($pembayaran->status !== 'MENUNGGU') {
                throw new ValidationException('Pembayaran hutang ini sudah diproses.');
            }

            $pembayaran->update([
                'status' => 'LUNAS',
                'waktu' => now(),
            ]);

            AuditLog::create([
                'aktor' => $pengguna->nama,
                'aksi' => 'LUNASI_HUTANG_PEMASOK',
                'detail' => $penerimaan->nomor . ' — Rp' . number_format($pembayaran->jumlah, 0, ',', '.'),
                'waktu' => now(),
            ]);

            return $pembayaran;
        });
    }

    public function listPending(): \Illuminate\Support\Collection
    {
        return PenerimaanBarang::where('status', StatusPenerimaan::MENUNGGU)
            ->with('pemasok', 'details.barang')
            ->orderBy('tanggal')
            ->get();
    }

    public function listAll(): \Illuminate\Support\Collection
    {
        return PenerimaanBarang::with('pemasok', 'pesanan')
            ->orderBy('tanggal', 'desc')
            ->get();
    }

    private function generateNomor(): string
    {
        return \App\Models\HarianCounter::nextNomor('TERIMA');
    }
}
