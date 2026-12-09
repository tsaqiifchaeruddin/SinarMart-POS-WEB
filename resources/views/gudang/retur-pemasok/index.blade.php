@extends('layouts.app')

@section('title', 'Retur ke Pemasok')

@section('content')
<div class="page-wrap max-w-7xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-emerald-700">Operasional gudang</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Retur ke Pemasok</h2>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500">
                Barang rusak dari penerimaan tidak masuk stok. Setelah penggantian barang kondisi baik diterima,
                stok bertambah otomatis sesuai qty penggantian.
            </p>
        </div>
        <a href="{{ route('gudang.penerimaan.index') }}" class="btn-secondary">
            <x-icon name="truck" class="h-4 w-4" /> Riwayat Penerimaan
        </a>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Menunggu penggantian</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['menunggu'], 0, ',', '.') }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Selesai</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['selesai'], 0, ',', '.') }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total retur</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['total'], 0, ',', '.') }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('gudang.retur-pemasok.index') }}" class="card mt-5 flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
        <label class="min-w-0 flex-1 text-sm">
            <span class="label">Cari</span>
            <input type="search" name="search" value="{{ request('search') }}" class="input" placeholder="Nomor retur, barang, pemasok, atau penerimaan">
        </label>
        <label class="text-sm sm:w-48">
            <span class="label">Status</span>
            <select name="status" class="input">
                <option value="">Semua status</option>
                <option value="MENUNGGU" @selected(request('status') === 'MENUNGGU')>Menunggu</option>
                <option value="DITERIMA" @selected(request('status') === 'DITERIMA')>Selesai</option>
            </select>
        </label>
        @if(request('penerimaan_id'))
            <input type="hidden" name="penerimaan_id" value="{{ request('penerimaan_id') }}">
        @endif
        <button type="submit" class="btn">Terapkan</button>
        @if(request()->hasAny(['search', 'status', 'penerimaan_id']))
            <a href="{{ route('gudang.retur-pemasok.index') }}" class="btn-secondary justify-center">Reset</a>
        @endif
    </form>

    <div class="mt-5 space-y-3">
        @forelse($returs as $retur)
            @php
                $sisa = $retur->sisa();
                $progress = $retur->qty > 0 ? min(100, (int) round(($retur->qty_diterima / $retur->qty) * 100)) : 0;
            @endphp
            <article class="card overflow-hidden">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-4 py-3.5 sm:px-5">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-sm font-bold text-slate-900">{{ $retur->nomor }}</p>
                            <x-status-badge :status="$retur->status" />
                        </div>
                        <p class="mt-1 truncate text-sm font-semibold text-slate-700">{{ $retur->nama_barang }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $retur->pemasok?->nama ?? '-' }} · {{ $retur->created_at->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-500">Nilai klaim</p>
                        <p class="text-sm font-bold text-slate-900">Rp {{ number_format($retur->qty * $retur->harga_beli, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="grid gap-4 px-4 py-4 sm:px-5 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <div>
                        <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                            <div>
                                <p class="text-xs text-slate-500">Qty rusak</p>
                                <p class="mt-0.5 font-semibold text-rose-700">{{ $retur->qty }} {{ $retur->barang?->satuan }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Sudah diganti</p>
                                <p class="mt-0.5 font-semibold text-emerald-700">{{ $retur->qty_diterima }} / {{ $retur->qty }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Sisa</p>
                                <p class="mt-0.5 font-semibold {{ $sisa > 0 ? 'text-amber-700' : 'text-slate-500' }}">{{ $sisa }} {{ $retur->barang?->satuan }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Penerimaan</p>
                                @if($retur->penerimaan)
                                    <a href="{{ route('gudang.penerimaan.show', $retur->penerimaan) }}" class="mt-0.5 inline-flex font-mono text-xs font-semibold text-emerald-700 hover:underline">
                                        {{ $retur->penerimaan->nomor }}
                                    </a>
                                @else
                                    <p class="mt-0.5 text-xs text-slate-400">-</p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4">
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $progress }}%"></div>
                            </div>
                            <p class="mt-1.5 text-xs text-slate-500">
                                @if($retur->qty_diterima > 0)
                                    Diterima oleh {{ $retur->diterima_oleh }} pada {{ $retur->waktu_terima?->format('d/m/Y H:i') }}.
                                @else
                                    Belum ada penggantian yang diterima.
                                @endif
                            </p>
                        </div>

                        @if($retur->catatan)
                            <p class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $retur->catatan }}</p>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200">
                        @if($sisa > 0)
                            @if(auth()->user()->isAdminGudang())
                                <form method="POST" action="{{ route('gudang.retur-pemasok.terima', $retur) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-900">Terima penggantian</h3>
                                        <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                            Masukkan jumlah barang kondisi baik yang datang. Stok langsung bertambah.
                                        </p>
                                    </div>
                                    <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-2">
                                        <label class="text-xs">
                                            <span class="label">Qty baik</span>
                                            <input type="number" name="qty_terima" value="{{ $sisa }}" min="1" max="{{ $sisa }}" required class="input">
                                        </label>
                                        <label class="text-xs">
                                            <span class="label">Catatan <span class="font-normal text-slate-400">(opsional)</span></span>
                                            <input type="text" name="catatan" maxlength="500" class="input" placeholder="No. surat jalan pengganti">
                                        </label>
                                    </div>
                                    <button type="submit" class="btn w-full justify-center">
                                        <x-icon name="check" class="h-4 w-4" /> Terima &amp; tambah stok
                                    </button>
                                </form>
                            @else
                                <div class="flex h-full min-h-28 flex-col items-center justify-center text-center">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                        <x-icon name="warning" class="h-5 w-5" />
                                    </span>
                                    <p class="mt-2 text-sm font-semibold text-amber-900">Menunggu Admin Gudang</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Penggantian diterima dan dicatat oleh Admin Gudang.</p>
                                </div>
                            @endif
                        @else
                            <div class="flex h-full min-h-28 flex-col items-center justify-center text-center">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                    <x-icon name="check" class="h-5 w-5" />
                                </span>
                                <p class="mt-2 text-sm font-semibold text-emerald-800">Retur selesai</p>
                                <p class="mt-0.5 text-xs text-slate-500">Seluruh penggantian sudah masuk stok.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="card px-6 py-14 text-center">
                <x-icon name="return" class="mx-auto h-10 w-10 text-slate-300" />
                <h3 class="mt-3 font-semibold text-slate-900">Belum ada retur ke pemasok</h3>
                <p class="mt-1 text-sm text-slate-500">Retur otomatis muncul saat Pemilik menyetujui penerimaan dengan barang rusak.</p>
            </div>
        @endforelse
    </div>

    @if($returs->hasPages())
        <div class="mt-5">{{ $returs->links() }}</div>
    @endif
</div>
@endsection
