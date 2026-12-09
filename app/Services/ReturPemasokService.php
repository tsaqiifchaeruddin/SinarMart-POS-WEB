<?php

namespace App\Services;

use App\Enums\StatusReturPemasok;
use App\Exceptions\AccessDeniedException;
use App\Exceptions\ValidationException;
use App\Models\AuditLog;
use App\Models\Barang;
use App\Models\PenyesuaianStok;
use App\Models\Pengguna;
use App\Models\ReturPemasok;
use Illuminate\Support\Facades\DB;

class ReturPemasokService
{
    public function terimaPenggantian(
        Pengguna $admin,
        int $returId,
        int $qty,
        ?string $catatan = null
    ): ReturPemasok {
        if (! $admin->isAdminGudang()) {
            throw new AccessDeniedException('Hanya Admin Gudang yang dapat menerima penggantian retur pemasok.');
        }

        if ($qty <= 0) {
            throw new ValidationException('Qty penggantian harus lebih dari 0.');
        }

        return DB::transaction(function () use ($admin, $returId, $qty, $catatan) {
            $retur = ReturPemasok::whereKey($returId)->lockForUpdate()->firstOrFail();
            $sisa = $retur->sisa();

            if ($retur->status === StatusReturPemasok::DITERIMA || $sisa <= 0) {
                throw new ValidationException('Retur pemasok ini sudah selesai diterima.');
            }

            if ($qty > $sisa) {
                throw new ValidationException(
                    "Qty penggantian melebihi sisa retur ({$sisa})."
                );
            }

            $barang = Barang::whereKey($retur->barang_id)->lockForUpdate()->first();

            if (! $barang) {
                throw new ValidationException("Barang {$retur->nama_barang} sudah tidak tersedia.");
            }

            $stokLama = $barang->stok;
            $barang->tambahStok($qty);

            PenyesuaianStok::create([
                'barang_id' => $barang->id,
                'stok_lama' => $stokLama,
                'stok_baru' => $barang->stok,
                'alasan' => 'Penggantian retur pemasok ' . $retur->nomor,
                'oleh' => $admin->nama,
                'waktu' => now(),
            ]);

            $retur->qty_diterima += $qty;
            $retur->diterima_oleh = $admin->nama;
            $retur->waktu_terima = now();

            if ($catatan !== null && trim($catatan) !== '') {
                $retur->catatan = trim($catatan);
            }

            if ($retur->qty_diterima >= $retur->qty) {
                $retur->status = StatusReturPemasok::DITERIMA;
            }

            $retur->save();

            AuditLog::create([
                'aktor' => $admin->nama,
                'aksi' => 'TERIMA_PENGGANTIAN_PEMASOK',
                'detail' => $retur->nomor . ' ' . $retur->nama_barang . ' x' . $qty
                    . ' — stok ' . $stokLama . ' menjadi ' . $barang->stok,
                'waktu' => now(),
            ]);

            return $retur->fresh();
        });
    }
}
