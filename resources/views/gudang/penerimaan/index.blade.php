@extends('layouts.app')

@section('title', 'Penerimaan Barang')

@section('content')
<div class="page-wrap">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Penerimaan barang</h2>
            <p class="mt-1 text-sm text-slate-500">Catat barang masuk dari pemasok dan pantau status verifikasi Pemilik.</p>
        </div>
        <a href="{{ route('gudang.penerimaan.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Penerimaan Baru</a>
    </div>

    <form method="GET" class="card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_200px_auto]">
            <div>
                <label for="search" class="label">Cari</label>
                <input id="search" name="search" type="text" value="{{ request('search') }}" class="input" placeholder="Nomor penerimaan atau faktur">
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="MENUNGGU" @selected(request('status') === 'MENUNGGU')>Menunggu verifikasi</option>
                    <option value="DISETUJUI" @selected(request('status') === 'DISETUJUI')>Disetujui</option>
                    <option value="DITOLAK" @selected(request('status') === 'DITOLAK')>Ditolak</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-dark">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('gudang.penerimaan.index') }}" class="btn-ghost">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Faktur</th>
                        <th>Tanggal</th>
                        <th>Pemasok</th>
                        <th class="text-right">Nilai</th>
                        <th class="text-right">Sisa Bayar</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penerimaans as $penerimaan)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-700">{{ $penerimaan->nomor }}</td>
                            <td class="text-slate-600">{{ $penerimaan->faktur }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $penerimaan->tanggal->format('d/m/Y') }}</td>
                            <td>
                                <p class="font-medium text-slate-900">{{ $penerimaan->pemasok->nama }}</p>
                                @if($penerimaan->pesanan)
                                    <p class="mt-0.5 text-xs text-slate-400">PO {{ $penerimaan->pesanan->nomor }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($penerimaan->totalNilai(), 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if($penerimaan->status === \App\Enums\StatusPenerimaan::DISETUJUI)
                                    <span class="{{ $penerimaan->sisaPembayaran() > 0 ? 'text-amber-700' : 'text-emerald-700' }} font-semibold">
                                        Rp{{ number_format($penerimaan->sisaPembayaran(), 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="text-center"><x-status-badge :status="$penerimaan->status" /></td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('gudang.penerimaan.show', $penerimaan) }}" class="btn-secondary btn-sm">Detail</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="truck" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Belum ada penerimaan</p>
                                    <p class="mt-1 text-sm text-slate-500">Catat penerimaan barang pertama dari pemasok.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $penerimaans->links() }}</div>
    </section>
</div>
@endsection
