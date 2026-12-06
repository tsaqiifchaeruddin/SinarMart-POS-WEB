<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Enums\StatusShift;
use App\Enums\TipeMutasiKas;
use App\Exceptions\ShiftException;
use App\Exceptions\ValidationException;
use App\Models\MutasiKas;
use App\Models\Pengguna;
use App\Models\Shift;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function bukaShift(Pengguna $kasir, int $modalAwal): Shift
    {
        if ($modalAwal < 0) {
            throw new ValidationException('Modal awal tidak boleh negatif.');
        }

        return DB::transaction(function () use ($kasir, $modalAwal) {
            // Kunci baris pengguna agar klik ganda tidak membuka dua shift sekaligus.
            Pengguna::whereKey($kasir->id)->lockForUpdate()->firstOrFail();

            $openShift = $kasir->shifts()
                ->where('status', StatusShift::BUKA)
                ->lockForUpdate()
                ->first();

            if ($openShift) {
                throw new ShiftException('Kasir ini masih memiliki shift terbuka. Tutup shift terlebih dahulu.');
            }

            return Shift::create([
                'kasir_id' => $kasir->id,
                'waktu_buka' => now(),
                'modal_awal' => $modalAwal,
                'status' => StatusShift::BUKA,
                'total_tunai' => 0,
                'total_nontunai' => 0,
                'total_refund_tunai' => 0,
                'total_ambil_kas' => 0,
                'total_setor_kas' => 0,
                'jumlah_transaksi' => 0,
            ]);
        });
    }

    public function getShiftTerbuka(Pengguna $kasir): ?Shift
    {
        return $kasir->shifts()->where('status', StatusShift::BUKA)->first();
    }

    public function muatShiftBerjalan(Pengguna $kasir): Shift
    {
        $shift = $this->getShiftTerbuka($kasir);

        if (! $shift) {
            throw new ShiftException('Belum ada shift terbuka. Buka shift terlebih dahulu.');
        }

        $this->refreshTotals($shift);

        return $shift->refresh();
    }

    public function previewTutup(Pengguna $kasir): Shift
    {
        return $this->muatShiftBerjalan($kasir);
    }

    public function tutupShift(Pengguna $kasir, int $uangFisik, string $catatan = '-'): Shift
    {
        if ($uangFisik < 0) {
            throw new ValidationException('Uang fisik tidak boleh negatif.');
        }

        return DB::transaction(function () use ($kasir, $uangFisik, $catatan) {
            $shift = $kasir->shifts()
                ->where('status', StatusShift::BUKA)
                ->lockForUpdate()
                ->first();

            if (! $shift) {
                throw new ShiftException('Tidak ada shift terbuka.');
            }

            // Keranjang yang belum dibayar tidak boleh menggantung setelah shift tutup.
            $shift->transaksis()
                ->where('status_bayar', StatusBayar::PENDING)
                ->update(['status_bayar' => StatusBayar::VOID]);

            $this->refreshTotals($shift);
            $shift->refresh();

            $shift->update([
                'uang_fisik' => $uangFisik,
                'selisih' => $uangFisik - $shift->uangSeharusnya(),
                'catatan' => $catatan,
                'waktu_tutup' => now(),
                'status' => StatusShift::TERTUTUP,
            ]);

            return $shift;
        });
    }

    public function catatMutasi(Shift $shift, TipeMutasiKas $tipe, int $jumlah, string $alasan, string $disetujuiOleh): MutasiKas
    {
        if ($tipe === TipeMutasiKas::REFUND) {
            throw new ValidationException('Refund hanya dibuat otomatis dari proses retur.');
        }

        if (! $shift->isOpen()) {
            throw new ShiftException('Mutasi kas hanya dapat dicatat pada shift yang masih terbuka.');
        }

        if ($jumlah <= 0) {
            throw new ValidationException('Jumlah mutasi harus lebih dari 0.');
        }

        if (blank($alasan)) {
            throw new ValidationException('Alasan mutasi kas wajib diisi.');
        }

        return DB::transaction(function () use ($shift, $tipe, $jumlah, $alasan, $disetujuiOleh) {
            // Kunci baris shift agar mutasi tidak bisa dicatat setelah shift ditutup
            // oleh proses lain, dan agar dua mutasi bersamaan tidak melewati saldo laci.
            $shift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();

            if (! $shift->isOpen()) {
                throw new ShiftException('Mutasi kas hanya dapat dicatat pada shift yang masih terbuka.');
            }

            $this->refreshTotals($shift);
            $shift->refresh();

            if ($tipe === TipeMutasiKas::AMBIL && $jumlah > $shift->uangSeharusnya()) {
                throw new ValidationException('Jumlah ambil kas melebihi uang yang tersedia di laci.');
            }

            $mutasi = MutasiKas::create([
                'shift_id' => $shift->id,
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'alasan' => $alasan,
                'disetujui_oleh' => $disetujuiOleh,
                'waktu' => now(),
            ]);

            $this->refreshTotals($shift);

            return $mutasi;
        });
    }

    public function getMutasi(Shift $shift): Collection
    {
        return $shift->mutasiKas()->orderBy('waktu')->get();
    }

    public function getShiftsByDate(\DateTimeInterface $date): Collection
    {
        return Shift::whereBetween('waktu_buka', [
            $date->format('Y-m-d 00:00:00'),
            $date->format('Y-m-d 23:59:59'),
        ])->get();
    }

    /**
     * Hitung ulang seluruh agregat shift dari data transaksi dan mutasi.
     */
    public function refreshTotals(Shift $shift): void
    {
        $transaksis = $shift->transaksis()
            ->where('status_bayar', StatusBayar::LUNAS)
            ->with('pembayaran')
            ->get();

        $shift->total_tunai = $transaksis
            ->filter(fn ($t) => $t->pembayaran?->metode === MetodeBayar::TUNAI)
            ->sum('total');

        $shift->total_nontunai = $transaksis
            ->filter(fn ($t) => $t->pembayaran && $t->pembayaran->metode !== MetodeBayar::TUNAI)
            ->sum('total');

        $shift->total_refund_tunai = $shift->mutasiKas()->where('tipe', TipeMutasiKas::REFUND)->sum('jumlah');
        $shift->total_ambil_kas = $shift->mutasiKas()->where('tipe', TipeMutasiKas::AMBIL)->sum('jumlah');
        $shift->total_setor_kas = $shift->mutasiKas()->where('tipe', TipeMutasiKas::SETOR)->sum('jumlah');
        $shift->jumlah_transaksi = $transaksis->count();

        $shift->save();
    }
}
