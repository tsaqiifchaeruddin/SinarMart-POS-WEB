@extends('layouts.app')

@section('title', 'Detail Shift')

@section('content')
<div class="page-wrap max-w-5xl">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('pemilik.shift.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar shift</a>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Shift {{ $shift->kasir->nama }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $shift->waktu_buka->translatedFormat('d F Y, H:i') }} — {{ $shift->waktu_tutup?->format('H:i') ?? 'berjalan' }}</p>
        </div>
        <x-status-badge :status="$shift->status" />
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-card"><p class="stat-label">Modal awal</p><p class="stat-value">Rp{{ number_format($shift->modal_awal, 0, ',', '.') }}</p></div>
        <div class="stat-card"><p class="stat-label">Uang seharusnya</p><p class="stat-value text-emerald-700">Rp{{ number_format($detail['uang_seharusnya'], 0, ',', '.') }}</p></div>
        <div class="stat-card"><p class="stat-label">Uang fisik</p><p class="stat-value">{{ $shift->uang_fisik !== null ? 'Rp' . number_format($shift->uang_fisik, 0, ',', '.') : '-' }}</p></div>
        <div class="stat-card">
            <p class="stat-label">Selisih</p>
            @if($detail['selisih'] === null)
                <p class="stat-value text-slate-400">—</p>
            @else
                <p class="stat-value {{ $detail['selisih'] === 0 ? 'text-emerald-700' : ($detail['selisih'] > 0 ? 'text-sky-700' : 'text-rose-600') }}">Rp{{ number_format($detail['selisih'], 0, ',', '.') }}</p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="card p-5 sm:p-6">
            <h3 class="section-title">Ringkasan penjualan</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Jumlah transaksi</dt><dd class="font-semibold">{{ $detail['transaksi_count'] }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Total penjualan</dt><dd class="font-semibold text-slate-900">Rp{{ number_format($detail['total_penjualan'], 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Tunai</dt><dd class="font-semibold text-emerald-700">Rp{{ number_format($detail['total_tunai'], 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">QRIS</dt><dd class="font-semibold">Rp{{ number_format($detail['total_qris'], 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Transfer</dt><dd class="font-semibold">Rp{{ number_format($detail['total_transfer'], 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-dashed border-slate-200 pt-3"><dt class="text-slate-500">Refund tunai</dt><dd class="font-semibold text-rose-600">−Rp{{ number_format($shift->total_refund_tunai, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Setor kas</dt><dd class="font-semibold text-emerald-700">+Rp{{ number_format($shift->total_setor_kas, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Ambil kas</dt><dd class="font-semibold text-rose-600">−Rp{{ number_format($shift->total_ambil_kas, 0, ',', '.') }}</dd></div>
            </dl>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4"><h3 class="section-title">Mutasi kas</h3></div>
            <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                @forelse($detail['mutasi']->sortByDesc('waktu') as $mutasi)
                    <div class="flex items-start justify-between gap-3 px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-800">{{ $mutasi->alasan }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $mutasi->waktu->format('d/m/Y H:i') }} · {{ $mutasi->disetujui_oleh }}</p>
                        </div>
                        <span class="shrink-0 text-sm font-semibold {{ $mutasi->tipe->value === 'SETOR' ? 'text-emerald-700' : 'text-rose-600' }}">
                            {{ $mutasi->tipe->value === 'SETOR' ? '+' : '−' }}Rp{{ number_format($mutasi->jumlah, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada mutasi kas.</p>
                @endforelse
            </div>
        </section>
    </div>

    @if($shift->catatan)
        <section class="card p-5">
            <h3 class="section-title">Catatan shift</h3>
            <p class="mt-2 text-sm text-slate-700">{{ $shift->catatan }}</p>
        </section>
    @endif

    @if($shift->status === \App\Enums\StatusShift::BUKA)
        <div class="flash border-amber-200 bg-amber-50 text-amber-800">
            <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <p>Shift ini masih terbuka. Kasir belum melakukan tutup shift.</p>
        </div>
    @endif
</div>
@endsection
