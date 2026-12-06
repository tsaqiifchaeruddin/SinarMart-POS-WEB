@extends('layouts.app')

@section('title', 'Tutup Shift')

@section('content')
@php($uangSeharusnya = $shift->uangSeharusnya())

<div class="page-wrap max-w-5xl"
     x-data="{ uangFisik: {{ (int) old('uang_fisik', $uangSeharusnya) }}, queued: 0 }"
     x-init="queued = window.SinarOfflineQueue.read().length; window.addEventListener('sinar-offline-queue-changed', () => queued = window.SinarOfflineQueue.read().length)">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Tutup shift</h2>
        <p class="mt-1 text-sm text-slate-500">Hitung uang fisik di laci, lalu cocokkan dengan uang seharusnya. Shift dibuka {{ $shift->waktu_buka->translatedFormat('d F Y, H:i') }}.</p>
    </div>

    @include('kasir.partials.offline-queue')

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-5">
        <section class="card p-5 sm:p-6 lg:col-span-3">
            <h3 class="section-title">Ringkasan shift</h3>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs text-slate-500">Modal awal</p>
                    <p class="mt-1 font-semibold text-slate-900">Rp{{ number_format($shift->modal_awal, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs text-slate-500">Jumlah transaksi</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $shift->jumlah_transaksi }}</p>
                </div>
                <div class="rounded-xl bg-emerald-50 p-3.5">
                    <p class="text-xs text-emerald-700">Penjualan tunai</p>
                    <p class="mt-1 font-semibold text-emerald-900">Rp{{ number_format($shift->total_tunai, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-sky-50 p-3.5">
                    <p class="text-xs text-sky-700">Non-tunai</p>
                    <p class="mt-1 font-semibold text-sky-900">Rp{{ number_format($shift->total_nontunai, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-rose-50 p-3.5">
                    <p class="text-xs text-rose-700">Refund tunai</p>
                    <p class="mt-1 font-semibold text-rose-900">−Rp{{ number_format($shift->total_refund_tunai, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs text-slate-500">Setor kas</p>
                    <p class="mt-1 font-semibold text-slate-900">+Rp{{ number_format($shift->total_setor_kas, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs text-slate-500">Ambil kas</p>
                    <p class="mt-1 font-semibold text-slate-900">−Rp{{ number_format($shift->total_ambil_kas, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-slate-900 p-3.5 text-white">
                    <p class="text-xs text-slate-300">Uang seharusnya</p>
                    <p class="mt-1 text-lg font-bold">Rp{{ number_format($uangSeharusnya, 0, ',', '.') }}</p>
                </div>
            </div>

            @if($shift->mutasiKas->isNotEmpty())
                <div class="mt-5">
                    <h4 class="text-sm font-semibold text-slate-900">Mutasi kas</h4>
                    <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                        @foreach($shift->mutasiKas->sortBy('waktu') as $mutasi)
                            <div class="flex items-start justify-between gap-3 px-3.5 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-700">{{ $mutasi->alasan }}</p>
                                    <p class="text-xs text-slate-500">{{ $mutasi->waktu->format('H:i') }} · {{ $mutasi->tipe->value }}</p>
                                </div>
                                <span class="shrink-0 font-semibold {{ $mutasi->tipe->value === 'SETOR' ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $mutasi->tipe->value === 'SETOR' ? '+' : '−' }}Rp{{ number_format($mutasi->jumlah, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <form method="POST" action="{{ route('kasir.shift.tutup') }}" class="card h-fit p-5 sm:p-6 lg:col-span-2">
            @csrf
            <h3 class="section-title">Uang fisik di laci</h3>
            <p class="helper mt-1">Masukkan jumlah uang yang benar-benar Anda hitung.</p>

            <div class="mt-4">
                <label for="uang_fisik" class="label">Jumlah uang fisik</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                    <input type="number" name="uang_fisik" id="uang_fisik" required min="0" step="1000"
                           x-model.number="uangFisik"
                           class="input input-lg pl-12 text-lg font-semibold" inputmode="numeric">
                </div>
                @error('uang_fisik')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="mt-4 rounded-2xl p-4 ring-1 ring-inset transition"
                 :class="uangFisik - {{ $uangSeharusnya }} === 0 ? 'bg-emerald-50 ring-emerald-200' : 'bg-amber-50 ring-amber-200'">
                <p class="text-xs font-medium" :class="uangFisik - {{ $uangSeharusnya }} === 0 ? 'text-emerald-700' : 'text-amber-800'">Selisih kas</p>
                <p class="mt-1 text-2xl font-bold tracking-tight"
                   :class="uangFisik - {{ $uangSeharusnya }} === 0 ? 'text-emerald-800' : (uangFisik - {{ $uangSeharusnya }} > 0 ? 'text-sky-800' : 'text-rose-700')">
                    <span x-text="uangFisik - {{ $uangSeharusnya }} >= 0 ? '+' : '−'"></span>Rp<span x-text="Math.abs(uangFisik - {{ $uangSeharusnya }}).toLocaleString('id-ID')"></span>
                </p>
                <p class="mt-1 text-xs" :class="uangFisik - {{ $uangSeharusnya }} === 0 ? 'text-emerald-700' : 'text-amber-700'"
                   x-text="uangFisik - {{ $uangSeharusnya }} === 0 ? 'Uang fisik sudah sesuai.' : (uangFisik - {{ $uangSeharusnya }} > 0 ? 'Uang fisik lebih dari seharusnya.' : 'Uang fisik kurang dari seharusnya.')"></p>
            </div>

            <div class="mt-4">
                <label for="catatan" class="label">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea name="catatan" id="catatan" rows="3" maxlength="500" class="input" placeholder="Contoh: selisih karena uang kembalian">{{ old('catatan') }}</textarea>
                @error('catatan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div x-show="queued > 0" x-cloak class="mt-5 flex items-start gap-2 rounded-xl bg-rose-50 p-3 text-xs leading-relaxed text-rose-700 ring-1 ring-inset ring-rose-200">
                <x-icon name="warning" class="mt-0.5 h-4 w-4 shrink-0" />
                Sinkronkan atau hapus antrean transaksi offline sebelum menutup shift.
            </div>

            <div class="mt-5 flex items-start gap-2 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                <x-icon name="warning" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                Setelah ditutup, shift tidak dapat dibuka kembali. Keranjang yang belum dibayar akan dibatalkan.
            </div>

            <button type="submit" :disabled="queued > 0" class="btn-dark mt-5 w-full py-3 disabled:cursor-not-allowed disabled:opacity-50">Tutup Shift</button>
        </form>
    </div>
</div>
@endsection
