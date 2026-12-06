<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Exceptions\ImmutableTransactionException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ShiftException;
use App\Exceptions\ValidationException;
use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;

class TransaksiService
{
    public function bukaShift(Pengguna $kasir, int $modalAwal): \App\Models\Shift
    {
        return app(ShiftService::class)->bukaShift($kasir, $modalAwal);
    }

    /**
     * Ambil keranjang PENDING yang masih berjalan untuk shift aktif.
     * Membuka halaman transaksi berulang kali tidak lagi membuat
     * transaksi baru yang menumpuk.
     */
    public function keranjangAktif(Pengguna $kasir): Transaksi
    {
        $shift = $this->shiftAktif($kasir);

        $transaksi = Transaksi::where('kasir_id', $kasir->id)
            ->where('shift_id', $shift->id)
            ->where('status_bayar', StatusBayar::PENDING)
            ->latest('id')
            ->first();

        return $transaksi ?? $this->buatKeranjang($kasir, $shift);
    }

    public function buatKeranjang(Pengguna $kasir, ?\App\Models\Shift $shift = null): Transaksi
    {
        $shift ??= $this->shiftAktif($kasir);

        return DB::transaction(function () use ($kasir, $shift) {
            $pajakPersen = $this->getPajakPersen();

            return Transaksi::create([
                'nomor' => Transaksi::generateNomor(),
                'shift_id' => $shift->id,
                'kasir_id' => $kasir->id,
                'waktu' => now(),
                'subtotal' => 0,
                'diskon_otomatis' => 0,
                'diskon_manual' => 0,
                'pajak_persen' => $pajakPersen,
                'pajak_nominal' => 0,
                'total' => 0,
                'status_bayar' => StatusBayar::PENDING,
                'idempotency_key' => Transaksi::generateIdempotencyKey(),
            ]);
        });
    }

    public function tambahBarang(Transaksi $transaksi, Barang $barang, int $qty): void
    {
        if ($qty <= 0) {
            throw new ValidationException('Jumlah harus lebih dari 0.');
        }

        DB::transaction(function () use ($transaksi, $barang, $qty) {
            $transaksi = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            $transaksi->pastikanBisaDiubah();

            $barang = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();

            if (! $barang->aktif) {
                throw new ValidationException("Barang {$barang->nama} sudah tidak dijual.");
            }

            if ($barang->harga_jual <= 0) {
                throw new ValidationException("Harga jual {$barang->nama} belum ditetapkan Pemilik.");
            }

            $existing = $transaksi->details()->where('barang_id', $barang->id)->first();
            $totalQty = $qty + ($existing ? $existing->qty : 0);

            $barang->cekStok($totalQty);

            if ($existing) {
                $existing->qty = $totalQty;
                $existing->subtotal = $totalQty * $existing->harga_jual;
                $existing->save();
            } else {
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->id,
                    'barang_id' => $barang->id,
                    'kode_barang' => $barang->kode,
                    'nama_barang' => $barang->nama,
                    'qty' => $qty,
                    'harga_jual' => $barang->harga_jual,
                    'harga_beli' => $barang->harga_beli,
                    'subtotal' => $qty * $barang->harga_jual,
                ]);
            }

            $transaksi->unsetRelation('details');
            $this->terapkanDiskon($transaksi, $this->getPajakPersen(), (int) $transaksi->diskon_manual);
        });
    }

    public function ubahQty(Transaksi $transaksi, Barang $barang, int $qty): void
    {
        DB::transaction(function () use ($transaksi, $barang, $qty) {
            $transaksi = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            $transaksi->pastikanBisaDiubah();

            $detail = $transaksi->details()->where('barang_id', $barang->id)->first();

            if (! $detail) {
                throw new ValidationException('Barang tidak ada di keranjang.');
            }

            if ($qty <= 0) {
                $detail->delete();
            } else {
                $barang = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();

                if (! $barang->aktif || $barang->harga_jual <= 0) {
                    throw new ValidationException("Barang {$barang->nama} sudah tidak dijual.");
                }

                $barang->cekStok($qty);
                $detail->qty = $qty;
                $detail->subtotal = $qty * $detail->harga_jual;
                $detail->save();
            }

            $transaksi->unsetRelation('details');
            $this->terapkanDiskon($transaksi, $this->getPajakPersen(), $this->diskonManualAman($transaksi));
        });
    }

    public function batalkanItem(Transaksi $transaksi, int $barangId): void
    {
        DB::transaction(function () use ($transaksi, $barangId) {
            $transaksi = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            $transaksi->pastikanBisaDiubah();
            $transaksi->details()->where('barang_id', $barangId)->delete();
            $transaksi->unsetRelation('details');
            $this->terapkanDiskon($transaksi, $this->getPajakPersen(), $this->diskonManualAman($transaksi));
        });
    }

    public function terapkanDiskon(Transaksi $transaksi, float $pajakPersen, int $diskonManual): void
    {
        $transaksi->hitungTotal($pajakPersen, $diskonManual);
        $transaksi->save();
    }

    public function hitungTotal(Transaksi $transaksi, float $pajakPersen, int $diskonManual): void
    {
        $this->terapkanDiskon($transaksi, $pajakPersen, $diskonManual);
    }

    public function getPajakPersen(): float
    {
        return \App\Models\Pengaturan::getPajakPersen();
    }

    public function bayar(Transaksi $transaksi, Pengguna $kasir, array $data): void
    {
        DB::transaction(function () use ($transaksi, $data) {
            // Kunci shift lebih dulu agar urutan lock sama dengan proses tutup shift.
            $shift = \App\Models\Shift::whereKey($transaksi->shift_id)->lockForUpdate()->first();

            if (! $shift || ! $shift->isOpen()) {
                throw new ShiftException('Shift sudah ditutup. Transaksi tidak dapat dibayar.');
            }

            $transaksi = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            $transaksi->pastikanBisaDiubah();

            $details = $transaksi->details()->get();

            if ($details->isEmpty()) {
                throw new ValidationException('Keranjang masih kosong.');
            }

            $metode = MetodeBayar::tryFrom($data['metode'] ?? '');

            if (! $metode) {
                throw new ValidationException('Metode pembayaran tidak valid.');
            }

            $pembayaran = new Pembayaran();
            $pembayaran->metode = $metode;
            $pembayaran->total = $transaksi->total;
            $pembayaran->referensi = $data['referensi'] ?? null;
            $pembayaran->status = StatusBayar::LUNAS;
            $pembayaran->waktu = now();

            if ($metode === MetodeBayar::TUNAI) {
                $pembayaran->uang_diterima = (int) ($data['uang_diterima'] ?? 0);
            } else {
                $pembayaran->nominal = (int) ($data['nominal'] ?? 0);
            }

            $pembayaran->validasi($transaksi->total);

            $pembayaran->transaksi_id = $transaksi->id;
            $pembayaran->save();

            // Kunci seluruh baris stok lalu validasi ulang untuk mencegah oversell.
            $barangs = Barang::whereIn('id', $details->pluck('barang_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($details as $detail) {
                $barang = $barangs->get($detail->barang_id);

                if (! $barang) {
                    throw new NotFoundException("Barang {$detail->nama_barang} sudah tidak tersedia.");
                }

                $barang->cekStok($detail->qty);
                $barang->kurangiStok($detail->qty);
            }

            $transaksi->status_bayar = StatusBayar::LUNAS;
            $transaksi->sync_status = 'MENUNGGU';
            $transaksi->save();

            app(ShiftService::class)->refreshTotals($shift);
        });
    }

    public function batalkan(Transaksi $transaksi): void
    {
        DB::transaction(function () use ($transaksi) {
            $transaksi = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            $transaksi->pastikanBisaDiubah();
            $transaksi->status_bayar = StatusBayar::VOID;
            $transaksi->save();
            app(ShiftService::class)->refreshTotals($transaksi->shift);
        });
    }

    public function checkDuplicate(Transaksi $transaksi): ?Transaksi
    {
        $transaksi->loadMissing('details');

        if ($transaksi->details->isEmpty()) {
            return null;
        }

        $target = $transaksi->details
            ->map(fn ($detail) => [
                $detail->barang_id,
                $detail->qty,
                $detail->harga_jual,
            ])
            ->sortBy(fn ($detail) => $detail[0])
            ->values()
            ->toArray();

        return Transaksi::with('details')
            ->where('kasir_id', $transaksi->kasir_id)
            ->where('id', '!=', $transaksi->id)
            ->where('status_bayar', StatusBayar::LUNAS)
            ->whereBetween('waktu', [
                $transaksi->waktu->copy()->subMinute(),
                $transaksi->waktu->copy()->addMinute(),
            ])
            ->where('total', $transaksi->total)
            ->whereHas('details', function ($q) use ($transaksi) {
                $q->whereIn('barang_id', $transaksi->details->pluck('barang_id'));
            }, '=', $transaksi->details->count())
            ->get()
            ->first(function (Transaksi $kandidat) use ($target) {
                $details = $kandidat->details
                    ->map(fn ($detail) => [
                        $detail->barang_id,
                        $detail->qty,
                        $detail->harga_jual,
                    ])
                    ->sortBy(fn ($detail) => $detail[0])
                    ->values()
                    ->toArray();

                return $details === $target;
            });
    }

    private function diskonManualAman(Transaksi $transaksi): int
    {
        $transaksi->hitungSubtotal();
        $maksimal = max(0, $transaksi->subtotal - $transaksi->hitungDiskonOtomatis());

        return min((int) $transaksi->diskon_manual, $maksimal);
    }

    private function shiftAktif(Pengguna $kasir): \App\Models\Shift
    {
        $shift = app(ShiftService::class)->getShiftTerbuka($kasir);

        if (! $shift) {
            throw new ShiftException('Buka shift terlebih dahulu sebelum melayani penjualan.');
        }

        return $shift;
    }
}
