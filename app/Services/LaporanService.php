<?php

namespace App\Services;

use App\Enums\StatusBayar;
use App\Enums\StatusRetur;
use App\Models\Transaksi;
use App\Models\Retur;
use App\Models\Barang;
use App\Models\Shift;
use App\Models\Pengguna;
use App\Models\DetailTransaksi;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    public function laporan(\DateTimeInterface $mulai, \DateTimeInterface $selesai): array
    {
        $start = $mulai->format('Y-m-d 00:00:00');
        $end = $selesai->format('Y-m-d 23:59:59');

        $penjualan = $this->getSalesSummary($start, $end);
        $refundSummary = $this->getReturnSummary($start, $end);
        $refund = $refundSummary['refund'];
        $produkTerlaris = $this->getTopProducts($start, $end, 10);
        $stokMenipis = Barang::where('aktif', true)
            ->whereRaw('stok <= stok_minimum')
            ->get();
        $transaksiList = Transaksi::with('details', 'pembayaran', 'kasir')
            ->where('status_bayar', StatusBayar::LUNAS)
            ->whereBetween('waktu', [$start, $end])
            ->orderByDesc('waktu')
            ->limit(200)
            ->get();

        $penjualanBersih = $penjualan['total'] - $refund;

        // Refund berisi pajak yang bukan pendapatan toko. Barang retur baik
        // kembali ke stok sehingga HPP-nya tidak lagi menjadi beban penjualan.
        $labaBersih = $penjualan['laba_kotor']
            - ($refund - $refundSummary['refund_tax'])
            + $refundSummary['cogs_baik'];

        return [
            'mulai' => $mulai,
            'selesai' => $selesai,
            'penjualan' => $penjualan,
            'refund' => $refund,
            'refund_summary' => $refundSummary,
            'penjualan_bersih' => $penjualanBersih,
            'laba_bersih' => (int) round($labaBersih),
            'produk_terlaris' => $produkTerlaris,
            'stok_menipis' => $stokMenipis,
            'transaksi' => $transaksiList,
        ];
    }

    public function hariIni(): array
    {
        return $this->laporan(now(), now());
    }

    public function getSalesSummary(string $start, string $end): array
    {
        $result = DB::table('transaksi as t')
            ->leftJoin('pembayaran as p', 'p.transaksi_id', '=', 't.id')
            ->where('t.status_bayar', StatusBayar::LUNAS->value)
            ->whereBetween('t.waktu', [$start, $end])
            ->selectRaw("
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(t.subtotal), 0) as subtotal,
                COALESCE(SUM(t.diskon_otomatis), 0) as diskon_otomatis,
                COALESCE(SUM(t.diskon_manual), 0) as diskon_manual,
                COALESCE(SUM(t.pajak_nominal), 0) as pajak,
                COALESCE(SUM(t.total), 0) as total,
                COALESCE(SUM(CASE WHEN p.metode = 'TUNAI' THEN p.total ELSE 0 END), 0) as tunai,
                COALESCE(SUM(CASE WHEN p.metode IS NOT NULL AND p.metode != 'TUNAI' THEN p.total ELSE 0 END), 0) as nontunai
            ")
            ->first();

        $cogsResult = DB::table('detail_transaksi as d')
            ->join('transaksi as t', 't.id', '=', 'd.transaksi_id')
            ->where('t.status_bayar', StatusBayar::LUNAS->value)
            ->whereBetween('t.waktu', [$start, $end])
            ->selectRaw('
                COALESCE(SUM(d.harga_beli * d.qty), 0) as cogs
            ')
            ->first();

        // Pajak bukan pendapatan toko, jadi laba kotor dihitung dari penjualan neto pajak.
        $labaKotor = (($result->total ?? 0) - ($result->pajak ?? 0)) - ($cogsResult->cogs ?? 0);

        return [
            'jumlah_transaksi' => $result->jumlah_transaksi ?? 0,
            'subtotal' => $result->subtotal ?? 0,
            'diskon_otomatis' => $result->diskon_otomatis ?? 0,
            'diskon_manual' => $result->diskon_manual ?? 0,
            'pajak' => $result->pajak ?? 0,
            'total' => $result->total ?? 0,
            'tunai' => $result->tunai ?? 0,
            'nontunai' => $result->nontunai ?? 0,
            'cogs' => $cogsResult->cogs ?? 0,
            'laba_kotor' => $labaKotor,
        ];
    }

    public function getRefundSummary(string $start, string $end): int
    {
        return $this->getReturnSummary($start, $end)['refund'];
    }

    /**
     * Ringkasan retur disetujui berdasarkan waktu persetujuan, bukan waktu pengajuan.
     */
    public function getReturnSummary(string $start, string $end): array
    {
        $result = DB::table('detail_retur as dr')
            ->join('retur as r', 'r.id', '=', 'dr.retur_id')
            ->join('transaksi as t', 't.id', '=', 'r.transaksi_id')
            ->where('r.status', StatusRetur::DISETUJUI->value)
            ->whereRaw('COALESCE(r.waktu_approve, r.waktu) BETWEEN ? AND ?', [$start, $end])
            ->selectRaw("
                COALESCE(SUM(dr.refund), 0) as refund,
                COALESCE(SUM(CASE WHEN dr.kondisi = 'BAIK' THEN dr.harga_beli * dr.qty ELSE 0 END), 0) as cogs_baik,
                COALESCE(SUM(CASE WHEN dr.kondisi = 'RUSAK' THEN dr.harga_beli * dr.qty ELSE 0 END), 0) as cogs_rusak,
                COALESCE(SUM(CASE WHEN t.total > 0 THEN dr.refund * t.pajak_nominal / t.total ELSE 0 END), 0) as refund_tax
            ")
            ->first();

        return [
            'refund' => (int) round($result->refund ?? 0),
            'cogs_baik' => (int) round($result->cogs_baik ?? 0),
            'cogs_rusak' => (int) round($result->cogs_rusak ?? 0),
            'refund_tax' => (int) round($result->refund_tax ?? 0),
        ];
    }

    public function getTopProducts(string $start, string $end, int $limit = 10): Collection
    {
        $sales = DB::table('detail_transaksi as d')
            ->join('transaksi as t', 't.id', '=', 'd.transaksi_id')
            ->where('t.status_bayar', StatusBayar::LUNAS->value)
            ->whereBetween('t.waktu', [$start, $end])
            ->selectRaw('d.barang_id, d.kode_barang, d.nama_barang, SUM(d.qty) as qty, SUM(d.subtotal) as total')
            ->groupBy('d.barang_id', 'd.kode_barang', 'd.nama_barang')
            ->get();

        $returns = DB::table('detail_retur as dr')
            ->join('retur as r', 'r.id', '=', 'dr.retur_id')
            ->where('r.status', StatusRetur::DISETUJUI->value)
            ->whereRaw('COALESCE(r.waktu_approve, r.waktu) BETWEEN ? AND ?', [$start, $end])
            ->selectRaw('dr.barang_id, SUM(dr.qty) as qty, SUM(dr.refund) as total')
            ->groupBy('dr.barang_id')
            ->get()
            ->keyBy('barang_id');

        return $sales
            ->map(function ($item) use ($returns) {
                $retur = $returns->get($item->barang_id);

                $item->qty = max(0, (int) $item->qty - (int) ($retur->qty ?? 0));
                $item->total = max(0, (int) $item->total - (int) ($retur->total ?? 0));

                return $item;
            })
            ->filter(fn ($item) => $item->qty > 0)
            ->sortByDesc('qty')
            ->take($limit)
            ->values();
    }

    public function getTopProductsByPeriod(string $period, ?\DateTimeInterface $dari = null, ?\DateTimeInterface $sampai = null): Collection
    {
        $now = now();

        if ($dari || $sampai) {
            $mulai = $dari ? Carbon::parse($dari)->startOfDay() : $now->copy()->startOfDay();
            $selesai = $sampai ? Carbon::parse($sampai)->endOfDay() : $now->copy()->endOfDay();
        } else {
            $mulai = match ($period) {
                'harian' => $now->copy()->startOfDay(),
                'mingguan' => $now->copy()->startOfWeek(),
                'bulanan' => $now->copy()->startOfMonth(),
                default => $now->copy()->startOfDay(),
            };
            $selesai = $now->copy()->endOfDay();
        }

        return $this->getTopProducts($mulai->format('Y-m-d H:i:s'), $selesai->format('Y-m-d H:i:s'), 10);
    }

    public function getShiftSummary(\DateTimeInterface $date): Collection
    {
        $start = $date->format('Y-m-d 00:00:00');
        $end = $date->format('Y-m-d 23:59:59');

        return Shift::with('kasir', 'mutasiKas')
            ->whereBetween('waktu_buka', [$start, $end])
            ->orderBy('waktu_buka')
            ->get();
    }

    public function getShiftDetail(Shift $shift): array
    {
        // Rekap shift yang sudah ditutup bersifat permanen. Hanya shift berjalan
        // yang agregatnya dihitung ulang dari transaksi dan mutasi kas.
        if ($shift->isOpen()) {
            app(ShiftService::class)->refreshTotals($shift);
        }

        $shift->refresh()->load('kasir', 'transaksis.details', 'transaksis.pembayaran', 'mutasiKas');

        $transaksis = $shift->transaksis->where('status_bayar', StatusBayar::LUNAS);
        $tunai = $transaksis->filter(fn ($t) => $t->pembayaran?->metode === \App\Enums\MetodeBayar::TUNAI);
        $nonTunai = $transaksis->filter(fn ($t) => $t->pembayaran?->metode && $t->pembayaran->metode !== \App\Enums\MetodeBayar::TUNAI);

        $uangSeharusnya = $shift->uangSeharusnya();
        $selisih = $shift->status === \App\Enums\StatusShift::TERTUTUP
            ? (int) $shift->selisih
            : null;

        return [
            'shift' => $shift,
            'uang_seharusnya' => $uangSeharusnya,
            'selisih' => $selisih,
            'transaksi_count' => $transaksis->count(),
            'total_tunai' => $tunai->sum('total'),
            'total_nontunai' => $nonTunai->sum('total'),
            'total_qris' => $transaksis->filter(fn ($t) => $t->pembayaran?->metode === \App\Enums\MetodeBayar::QRIS)->sum('total'),
            'total_transfer' => $transaksis->filter(fn ($t) => $t->pembayaran?->metode === \App\Enums\MetodeBayar::TRANSFER)->sum('total'),
            'total_penjualan' => $transaksis->sum('total'),
            'mutasi' => $shift->mutasiKas,
        ];
    }
}