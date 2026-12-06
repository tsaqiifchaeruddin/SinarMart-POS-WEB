@extends('layouts.app')

@section('title', 'Dashboard Pemilik')

@section('content')
@php
    $totalPembayaran = max(1, $laporan['penjualan']['tunai'] + $laporan['penjualan']['nontunai']);
    $persenTunai = round($laporan['penjualan']['tunai'] / $totalPembayaran * 100);
    $persenNonTunai = 100 - $persenTunai;
@endphp

<div class="page-wrap">
    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-emerald-900 p-5 text-white shadow-xl shadow-emerald-950/10 sm:p-7">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-emerald-200 ring-1 ring-white/15">
                    <span class="h-2 w-2 rounded-full bg-emerald-300"></span> Ringkasan {{ $laporan['mulai']->format('d/m/Y') }}
                </span>
                <h2 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Toko berjalan, angka terpantau</h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-slate-300">Pantau penjualan, laba, retur, dan stok dalam satu tampilan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pemilik.laporan') }}" class="btn bg-white text-emerald-900 hover:bg-emerald-50">
                    <x-icon name="chart" class="h-4 w-4" /> Buka Laporan
                </a>
                <a href="{{ route('pemilik.pengaturan') }}" class="btn border border-white/20 bg-white/10 text-white hover:bg-white/20">Pengaturan</a>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-6">
            <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                <p class="text-xs text-slate-300">Penjualan</p>
                <p class="mt-1 text-lg font-bold">Rp{{ number_format($laporan['penjualan']['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                <p class="text-xs text-slate-300">Transaksi</p>
                <p class="mt-1 text-lg font-bold">{{ number_format($laporan['penjualan']['jumlah_transaksi'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-emerald-400/15 p-4 ring-1 ring-emerald-300/20">
                <p class="text-xs text-emerald-200">Laba kotor</p>
                <p class="mt-1 text-lg font-bold text-emerald-100">Rp{{ number_format($laporan['penjualan']['laba_kotor'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                <p class="text-xs text-slate-300">Penjualan bersih</p>
                <p class="mt-1 text-lg font-bold">Rp{{ number_format($laporan['penjualan_bersih'], 0, ',', '.') }}</p>
            </div>
            <a href="{{ route('pemilik.retur.index') }}" class="rounded-2xl bg-amber-400/15 p-4 ring-1 ring-amber-300/20 transition hover:bg-amber-400/20">
                <p class="text-xs text-amber-200">Retur menunggu</p>
                <p class="mt-1 text-lg font-bold text-amber-100">{{ $pendingRetur }}</p>
            </a>
            <a href="{{ route('pemilik.penerimaan.index') }}" class="rounded-2xl bg-rose-400/15 p-4 ring-1 ring-rose-300/20 transition hover:bg-rose-400/20">
                <p class="text-xs text-rose-200">Penerimaan menunggu</p>
                <p class="mt-1 text-lg font-bold text-rose-100">{{ $penerimaanMenunggu->count() }}</p>
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="section-title">Komposisi pembayaran</h3>
                    <p class="helper mt-0.5">Perbandingan tunai dan non-tunai hari ini.</p>
                </div>
                <span class="badge bg-slate-100 text-slate-600 ring-slate-200">{{ $laporan['penjualan']['jumlah_transaksi'] }} transaksi</span>
            </div>

            <div class="mt-5 flex h-4 overflow-hidden rounded-full bg-slate-100">
                <div class="bg-emerald-500" style="width: {{ $persenTunai }}%"></div>
                <div class="bg-sky-500" style="width: {{ $persenNonTunai }}%"></div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-slate-500">Tunai ({{ $persenTunai }}%)</p>
                    <p class="text-lg font-bold text-slate-900">Rp{{ number_format($laporan['penjualan']['tunai'], 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Non-tunai ({{ $persenNonTunai }}%)</p>
                    <p class="text-lg font-bold text-slate-900">Rp{{ number_format($laporan['penjualan']['nontunai'], 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-3 gap-3 border-t border-slate-200 pt-4 text-sm">
                <div><p class="text-xs text-slate-500">Diskon otomatis</p><p class="mt-0.5 font-semibold text-slate-900">Rp{{ number_format($laporan['penjualan']['diskon_otomatis'], 0, ',', '.') }}</p></div>
                <div><p class="text-xs text-slate-500">Diskon manual</p><p class="mt-0.5 font-semibold text-slate-900">Rp{{ number_format($laporan['penjualan']['diskon_manual'], 0, ',', '.') }}</p></div>
                <div><p class="text-xs text-slate-500">Refund</p><p class="mt-0.5 font-semibold text-rose-600">Rp{{ number_format($laporan['refund'], 0, ',', '.') }}</p></div>
            </div>
        </section>

        <div class="space-y-5">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3.5">
                    <h3 class="text-sm font-semibold text-slate-900">Retur menunggu</h3>
                    <a href="{{ route('pemilik.retur.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($returMenunggu as $retur)
                        <a href="{{ route('pemilik.retur.show', $retur) }}" class="block px-4 py-3 transition hover:bg-slate-50">
                            <p class="font-mono text-sm font-semibold text-slate-800">{{ $retur->nomor }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $retur->kasir?->nama }} · Rp{{ number_format($retur->total_refund, 0, ',', '.') }}</p>
                        </a>
                    @empty
                        <p class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada retur menunggu.</p>
                    @endforelse
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3.5">
                    <h3 class="text-sm font-semibold text-slate-900">Penerimaan menunggu</h3>
                    <a href="{{ route('pemilik.penerimaan.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($penerimaanMenunggu as $penerimaan)
                        <a href="{{ route('pemilik.penerimaan.show', $penerimaan) }}" class="block px-4 py-3 transition hover:bg-slate-50">
                            <p class="font-mono text-sm font-semibold text-slate-800">{{ $penerimaan->nomor }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $penerimaan->pemasok?->nama }}</p>
                        </a>
                    @empty
                        <p class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada penerimaan menunggu.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
        @foreach(['Harian' => $topProductsHarian, 'Mingguan' => $topProductsMingguan, 'Bulanan' => $topProductsBulanan] as $judul => $produk)
            <section class="card p-4">
                <h3 class="section-title">Produk terlaris {{ strtolower($judul) }}</h3>
                <div class="mt-3 space-y-2.5">
                    @forelse($produk as $index => $item)
                        <div class="flex items-center gap-2 text-sm">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-500">{{ $index + 1 }}</span>
                            <span class="min-w-0 flex-1 truncate text-slate-600">{{ $item->nama_barang }}</span>
                            <span class="shrink-0 font-semibold text-slate-900">{{ $item->qty }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada data.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection
