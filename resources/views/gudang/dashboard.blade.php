@extends('layouts.app')

@section('title', 'Dashboard Gudang')

@section('content')
<div class="page-wrap">
    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 p-5 text-white shadow-xl shadow-slate-950/10 sm:p-7">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-emerald-200 ring-1 ring-white/15">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Operasional gudang
                </span>
                <h2 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Stok rapi, penerimaan terkendali</h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-slate-300">Catat barang masuk dari pemasok, pantau stok minimum, dan siapkan pesanan pembelian.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('gudang.penerimaan.create') }}" class="btn bg-white text-slate-900 hover:bg-slate-100">
                    <x-icon name="plus" class="h-4 w-4" /> Penerimaan Baru
                </a>
                <a href="{{ route('gudang.pesanan.create') }}" class="btn border border-white/20 bg-white/10 text-white hover:bg-white/20">
                    Buat Pesanan
                </a>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
            <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                <p class="text-xs text-slate-300">Barang aktif</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($stats['total_barang'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-rose-500/15 p-4 ring-1 ring-rose-400/20">
                <p class="text-xs text-rose-200">Stok menipis</p>
                <p class="mt-1 text-2xl font-bold text-rose-100">{{ number_format($stats['stok_menipis'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-amber-500/15 p-4 ring-1 ring-amber-400/20">
                <p class="text-xs text-amber-200">Menunggu verifikasi</p>
                <p class="mt-1 text-2xl font-bold text-amber-100">{{ number_format($stats['penerimaan_menunggu'], 0, ',', '.') }}</p>
            </div>
            <a href="{{ route('gudang.retur-pemasok.index') }}" class="rounded-2xl bg-sky-500/15 p-4 ring-1 ring-sky-400/20 transition hover:bg-sky-500/25">
                <p class="text-xs text-sky-200">Retur pemasok</p>
                <p class="mt-1 text-2xl font-bold text-sky-100">{{ number_format($stats['retur_pemasok_menunggu'], 0, ',', '.') }}</p>
            </a>
            <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                <p class="text-xs text-slate-300">Pesanan draft</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($stats['pesanan_draft'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                <p class="text-xs text-slate-300">Pemasok aktif</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($stats['pemasok_aktif'], 0, ',', '.') }}</p>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div class="flex items-center gap-2">
                    <x-icon name="warning" class="h-5 w-5 text-rose-500" />
                    <div>
                        <h3 class="section-title">Stok menipis</h3>
                        <p class="helper mt-0.5">Stok berada di bawah atau sama dengan batas minimum.</p>
                    </div>
                </div>
                <span class="badge bg-rose-50 text-rose-700 ring-rose-200">{{ $lowStock->count() }}</span>
            </div>

            <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                @forelse($lowStock as $barang)
                    <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $barang->nama }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $barang->kode }} · {{ $barang->kategori?->nama }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-sm font-bold {{ $barang->stok <= 0 ? 'text-rose-600' : 'text-amber-700' }}">{{ $barang->stok }} {{ $barang->satuan }}</p>
                            <p class="text-[11px] text-slate-400">min. {{ $barang->stok_minimum }}</p>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center">
                        <x-icon name="check" class="mx-auto h-8 w-8 text-emerald-500" />
                        <p class="mt-2 text-sm text-slate-500">Semua stok dalam batas aman.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div class="flex items-center gap-2">
                    <x-icon name="truck" class="h-5 w-5 text-amber-500" />
                    <div>
                        <h3 class="section-title">Menunggu verifikasi</h3>
                        <p class="helper mt-0.5">Penerimaan yang belum disetujui Pemilik.</p>
                    </div>
                </div>
                <span class="badge bg-amber-50 text-amber-700 ring-amber-200">{{ $pendingPenerimaan->count() }}</span>
            </div>

            <div class="max-h-96 divide-y divide-slate-100">
                @forelse($pendingPenerimaan as $penerimaan)
                    <a href="{{ route('gudang.penerimaan.show', $penerimaan) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-50">
                        <div class="min-w-0">
                            <p class="truncate font-mono text-sm font-semibold text-slate-800">{{ $penerimaan->nomor }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $penerimaan->pemasok->nama }} · {{ $penerimaan->tanggal->format('d/m/Y') }}</p>
                        </div>
                        <span class="shrink-0 badge bg-amber-50 text-amber-700 ring-amber-200">Detail</span>
                    </a>
                @empty
                    <div class="px-5 py-12 text-center">
                        <x-icon name="check" class="mx-auto h-8 w-8 text-emerald-500" />
                        <p class="mt-2 text-sm text-slate-500">Tidak ada penerimaan tertunda.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <a href="{{ route('gudang.barang.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700"><x-icon name="box" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Kelola Barang</h3>
            <p class="mt-1 text-sm text-slate-500">Tambah, edit, dan nonaktifkan barang.</p>
        </a>
        <a href="{{ route('gudang.penerimaan.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-100 text-sky-700"><x-icon name="truck" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Riwayat Penerimaan</h3>
            <p class="mt-1 text-sm text-slate-500">Lihat faktur dan status verifikasi.</p>
        </a>
        <a href="{{ route('gudang.pesanan.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-700"><x-icon name="clipboard" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Pesanan Pembelian</h3>
            <p class="mt-1 text-sm text-slate-500">Buat dan kirim PO ke pemasok.</p>
        </a>
        <a href="{{ route('gudang.pemasok.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700"><x-icon name="users" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Data Pemasok</h3>
            <p class="mt-1 text-sm text-slate-500">Kelola kontak dan status pemasok.</p>
        </a>
        <a href="{{ route('gudang.retur-pemasok.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-700"><x-icon name="return" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Retur ke Pemasok</h3>
            <p class="mt-1 text-sm text-slate-500">Terima penggantian barang rusak.</p>
        </a>
    </div>
</div>
@endsection
