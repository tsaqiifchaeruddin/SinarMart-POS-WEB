<?php

namespace App\Services;

use App\Enums\KondisiBarang;
use App\Enums\MetodeBayar;
use App\Enums\StatusRetur;
use App\Enums\StatusSync;
use App\Enums\TipeMutasiKas;
use App\Exceptions\NotFoundException;
use App\Exceptions\ReturnException;
use App\Exceptions\ValidationException;
use App\Models\AuditLog;
use App\Models\DetailRetur;
use App\Models\DetailTransaksi;
use App\Models\MutasiKas;
use App\Models\Pengguna;
use App\Models\PenyesuaianStok;
use App\Models\Retur;
use App\Models\Transaksi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReturService
{
    public function ajukan(Pengguna $kasir, string $trxNomor, array $lines, string $alasan): Retur
    {
        if (empty($lines)) {
            throw new ValidationException('Pilih minimal satu barang untuk diretur.');
        }

        if (blank($alasan)) {
            throw new ValidationException('Alasan retur wajib diisi.');
        }

        return DB::transaction(function () use ($kasir, $trxNomor, $lines, $alasan) {
            $trx = Transaksi::where('nomor', $trxNomor)
                ->with('details', 'pembayaran')
                ->first();

            if (! $trx) {
                throw new NotFoundException('Transaksi tidak ditemukan.');
            }

            if ($trx->kasir_id !== $kasir->id && ! $kasir->isPemilik()) {
                throw new ReturnException('Anda hanya dapat meretur transaksi milik sendiri.');
            }

            if (! $trx->isLunas()) {
                throw new ReturnException('Transaksi belum lunas, tidak dapat diretur.');
            }

            if ($trx->waktu->copy()->addHours(48)->isPast()) {
                throw new ReturnException('Retur melewati batas 2 hari (48 jam) dari waktu pembelian.');
            }

            $shiftId = $kasir->shifts()->where('status', 'BUKA')->value('id');

            if (! $shiftId) {
                throw new ReturnException('Buka shift terlebih dahulu sebelum mengajukan retur.');
            }

            $retur = Retur::create([
                'nomor' => Retur::generateNomor(),
                'transaksi_id' => $trx->id,
                'trx_nomor' => $trx->nomor,
                'kasir_id' => $kasir->id,
                'kasir_nama' => $kasir->nama,
                'shift_id' => $shiftId,
                'waktu' => now(),
                'alasan' => $alasan,
                'metode_refund' => $trx->pembayaran?->metode ?? MetodeBayar::TUNAI,
                'status' => StatusRetur::MENUNGGU,
                'sync_status' => StatusSync::MENUNGGU,
                'idempotency_key' => Retur::generateIdempotencyKey(),
            ]);

            foreach ($lines as $line) {
                $qty = (int) ($line['qty'] ?? 0);

                if ($qty < 1) {
                    throw new ValidationException('Qty retur harus lebih dari 0.');
                }

                $detail = $trx->details->firstWhere('barang_id', (int) $line['barang_id']);

                if (! $detail) {
                    throw new ValidationException('Barang tidak ada pada transaksi ini.');
                }

                $sudahDiretur = DetailRetur::whereHas('retur', function ($q) use ($trx) {
                    $q->where('transaksi_id', $trx->id)
                        ->where('status', '!=', StatusRetur::DITOLAK);
                })->where('barang_id', $detail->barang_id)->sum('qty');

                if ($sudahDiretur + $qty > $detail->qty) {
                    throw new ReturnException(
                        "Qty retur {$detail->nama_barang} melebihi jumlah yang dibeli "
                        . "(dibeli {$detail->qty}, sudah diretur {$sudahDiretur})."
                    );
                }

                DetailRetur::create([
                    'retur_id' => $retur->id,
                    'barang_id' => $detail->barang_id,
                    'kode_barang' => $detail->kode_barang,
                    'nama_barang' => $detail->nama_barang,
                    'qty' => $qty,
                    'kondisi' => KondisiBarang::tryFrom($line['kondisi'] ?? '') ?? KondisiBarang::BAIK,
                    'harga_jual' => $detail->harga_jual,
                    'harga_beli' => $detail->harga_beli,
                    'refund' => self::hitungRefund($trx, $detail, $qty),
                ]);
            }

            $retur->load('details');
            $retur->hitungTotalRefund();

            AuditLog::create([
                'aktor' => $kasir->nama,
                'aksi' => 'AJUKAN_RETUR',
                'detail' => $retur->nomor . ' untuk ' . $trxNomor . ' refund '
                    . number_format($retur->total_refund, 0, ',', '.'),
                'waktu' => now(),
            ]);

            return $retur;
        });
    }

    public function setujui(Pengguna $pemilik, int $returId): Retur
    {
        if (! $pemilik->isPemilik()) {
            throw new \App\Exceptions\AccessDeniedException('Hanya Pemilik yang dapat menyetujui retur.');
        }

        return DB::transaction(function () use ($pemilik, $returId) {
            $retur = Retur::whereKey($returId)->lockForUpdate()->firstOrFail();
            $retur->load('details.barang', 'transaksi.details');

            if ($retur->status !== StatusRetur::MENUNGGU) {
                throw new ReturnException('Retur ini sudah diproses.');
            }

            // Validasi ulang: pengajuan lain bisa saja sudah disetujui lebih dulu.
            foreach ($retur->details as $detail) {
                $terjual = $retur->transaksi->details
                    ->firstWhere('barang_id', $detail->barang_id)?->qty ?? 0;

                $disetujuiLain = DetailRetur::whereHas('retur', function ($q) use ($retur) {
                    $q->where('transaksi_id', $retur->transaksi_id)
                        ->where('id', '!=', $retur->id)
                        ->where('status', StatusRetur::DISETUJUI);
                })->where('barang_id', $detail->barang_id)->sum('qty');

                if ($disetujuiLain + $detail->qty > $terjual) {
                    throw new ReturnException(
                        "Qty retur {$detail->nama_barang} melebihi sisa yang dapat diretur."
                    );
                }
            }

            $shiftId = $retur->shift_id;

            if ($retur->metode_refund === MetodeBayar::TUNAI) {
                $shift = $retur->kasir->shifts()->where('status', 'BUKA')->first();

                // Jika kasir sudah menutup shift, retur tetap dapat disetujui.
                // Refund tunai dicatat pada retur tanpa mengubah rekap shift lama
                // yang sudah permanen. Bila kasir punya shift baru, refund masuk ke
                // shift tersebut agar rekonsiliasi laci berikutnya tetap akurat.
                $shiftId = $shift?->id;
            }

            foreach ($retur->details as $detail) {
                $barang = $detail->barang;

                if (! $barang) {
                    throw new NotFoundException("Barang {$detail->nama_barang} sudah tidak tersedia.");
                }

                $barang = \App\Models\Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();

                if ($detail->kondisi === KondisiBarang::BAIK) {
                    $stokLama = $barang->stok;
                    $barang->tambahStok($detail->qty);

                    PenyesuaianStok::create([
                        'barang_id' => $barang->id,
                        'stok_lama' => $stokLama,
                        'stok_baru' => $barang->stok,
                        'alasan' => 'Retur barang baik ' . $retur->nomor,
                        'oleh' => $pemilik->nama,
                        'waktu' => now(),
                    ]);
                } else {
                    AuditLog::create([
                        'aktor' => $pemilik->nama,
                        'aksi' => 'RETUR_BARANG_RUSAK',
                        'detail' => $retur->nomor . ' ' . $detail->nama_barang . ' x' . $detail->qty
                            . ' (kerugian ' . number_format($detail->harga_beli * $detail->qty, 0, ',', '.') . ')',
                        'waktu' => now(),
                    ]);
                }
            }

            if ($retur->metode_refund === MetodeBayar::TUNAI && $retur->total_refund > 0 && $shiftId) {
                MutasiKas::create([
                    'shift_id' => $shiftId,
                    'tipe' => TipeMutasiKas::REFUND,
                    'jumlah' => $retur->total_refund,
                    'alasan' => 'Refund retur ' . $retur->nomor,
                    'disetujui_oleh' => $pemilik->nama,
                    'waktu' => now(),
                ]);
            } elseif ($retur->metode_refund === MetodeBayar::TUNAI && $retur->total_refund > 0) {
                AuditLog::create([
                    'aktor' => $pemilik->nama,
                    'aksi' => 'REFUND_TANPA_SHIFT',
                    'detail' => $retur->nomor . ' Rp' . number_format($retur->total_refund, 0, ',', '.')
                        . ' — kasir tidak memiliki shift terbuka',
                    'waktu' => now(),
                ]);
            }

            $retur->shift_id = $shiftId;
            $retur->setujui($pemilik->nama);

            if ($shiftId) {
                $shift = \App\Models\Shift::find($shiftId);

                if ($shift) {
                    app(ShiftService::class)->refreshTotals($shift);
                }
            }

            AuditLog::create([
                'aktor' => $pemilik->nama,
                'aksi' => 'SETUJUI_RETUR',
                'detail' => $retur->nomor . ' refund ' . number_format($retur->total_refund, 0, ',', '.'),
                'waktu' => now(),
            ]);

            return $retur->refresh();
        });
    }

    public function tolak(Pengguna $pemilik, int $returId, ?string $catatan = null): Retur
    {
        if (! $pemilik->isPemilik()) {
            throw new \App\Exceptions\AccessDeniedException('Hanya Pemilik yang dapat menolak retur.');
        }

        return DB::transaction(function () use ($pemilik, $returId, $catatan) {
            $retur = Retur::whereKey($returId)->lockForUpdate()->firstOrFail();

            if ($retur->status !== StatusRetur::MENUNGGU) {
                throw new ReturnException('Retur ini sudah diproses.');
            }

            $retur->tolak($pemilik->nama, $catatan);

            AuditLog::create([
                'aktor' => $pemilik->nama,
                'aksi' => 'TOLAK_RETUR',
                'detail' => $retur->nomor . ($catatan ? ' — ' . $catatan : ''),
                'waktu' => now(),
            ]);

            return $retur;
        });
    }

    public function listPending(): Collection
    {
        return Retur::where('status', StatusRetur::MENUNGGU)
            ->with('transaksi', 'kasir')
            ->orderBy('waktu')
            ->get();
    }

    public function listRecent(int $limit = 20): Collection
    {
        return Retur::with('transaksi', 'kasir')
            ->orderBy('waktu', 'desc')
            ->limit($limit)
            ->get();
    }

    public static function hitungRefund(Transaksi $trx, DetailTransaksi $detail, int $qty): int
    {
        if ($trx->subtotal <= 0 || $detail->qty <= 0) {
            return 0;
        }

        $proporsi = $trx->total / $trx->subtotal;
        $nilaiBaris = $detail->subtotal * $proporsi;

        return (int) round(($nilaiBaris / $detail->qty) * $qty);
    }
}
