@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Laporan Penjualan</h2>
            <p class="text-sm text-slate-500">{{ $laporan['mulai']->format('d/m/Y') }} — {{ $laporan['selesai']->format('d/m/Y') }}</p>
        </div>
        <button onclick="window.print()" class="no-print rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">
            Cetak Laporan
        </button>
    </div>

    <form method="GET" class="no-print flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ request('date_from', $dateFrom->format('Y-m-d')) }}"
                   class="rounded-lg border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
            <input type="date" name="date_to" value="{{ request('date_to', $dateTo->format('Y-m-d')) }}"
                   class="rounded-lg border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        </div>
        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Terapkan</button>
    </form>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Total Penjualan</p>
            <p class="mt-1 text-xl font-bold text-slate-900">Rp{{ number_format($laporan['penjualan']['total'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Transaksi</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($laporan['penjualan']['jumlah_transaksi'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Laba Kotor</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">Rp{{ number_format($laporan['penjualan']['laba_kotor'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Laba Bersih</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">Rp{{ number_format($laporan['laba_bersih'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Refund Disetujui</p>
            <p class="mt-1 text-xl font-bold text-rose-600">Rp{{ number_format($laporan['refund'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Penjualan Bersih</p>
            <p class="mt-1 text-xl font-bold text-slate-900">Rp{{ number_format($laporan['penjualan_bersih'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Transaksi Terbaru</h3>
                <p class="text-xs text-slate-500">Maksimal 200 transaksi terakhir pada periode ini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Waktu</th>
                            <th class="px-4 py-2.5">Kasir</th>
                            <th class="px-4 py-2.5">Metode</th>
                            <th class="px-4 py-2.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($laporan['transaksi'] as $trx)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5">
                                    <a href="{{ route('pemilik.transaksi.show', $trx) }}" class="font-medium text-emerald-700 hover:underline">{{ $trx->nomor }}</a>
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $trx->waktu->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $trx->kasir?->nama }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $trx->pembayaran?->metode?->label() ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-medium text-slate-900">Rp{{ number_format($trx->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada transaksi pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Metode Pembayaran</h3>
                <div class="flex justify-between text-sm"><span class="text-slate-600">Tunai</span><span class="font-medium">Rp{{ number_format($laporan['penjualan']['tunai'], 0, ',', '.') }}</span></div>
                <div class="mt-1 flex justify-between text-sm"><span class="text-slate-600">Non-tunai</span><span class="font-medium">Rp{{ number_format($laporan['penjualan']['nontunai'], 0, ',', '.') }}</span></div>
                <div class="mt-3 flex justify-between border-t border-slate-200 pt-3 text-sm"><span class="text-slate-600">Pajak</span><span class="font-medium">Rp{{ number_format($laporan['penjualan']['pajak'], 0, ',', '.') }}</span></div>
                <div class="mt-1 flex justify-between text-sm"><span class="text-slate-600">HPP</span><span class="font-medium">Rp{{ number_format($laporan['penjualan']['cogs'], 0, ',', '.') }}</span></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Produk Terlaris</h3>
                <div class="space-y-2">
                    @forelse($laporan['produk_terlaris'] as $produk)
                        <div class="flex justify-between gap-2 text-sm">
                            <span class="truncate text-slate-600">{{ $produk->nama_barang }}</span>
                            <span class="shrink-0 font-medium text-slate-900">{{ $produk->qty }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada penjualan.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Stok Menipis</h3>
                <div class="space-y-2">
                    @forelse($laporan['stok_menipis']->take(8) as $barang)
                        <div class="flex justify-between gap-2 text-sm">
                            <span class="truncate text-slate-600">{{ $barang->nama }}</span>
                            <span class="shrink-0 font-medium text-rose-600">{{ $barang->stok }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Semua stok aman.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    @media print {
        aside, header, footer, .no-print { display: none !important; }
        main { padding: 0 !important; }
        body { background: #fff !important; }
    }
</style>
@endpush
