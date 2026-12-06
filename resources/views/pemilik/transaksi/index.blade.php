@extends('layouts.app')

@section('title', 'Manajemen Transaksi')

@section('content')
<div class="page-wrap">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Manajemen transaksi</h2>
            <p class="mt-1 text-sm text-slate-500">Telusuri transaksi, periksa pembayaran, dan tandai transaksi yang diduga duplikat.</p>
        </div>
    </div>

    <form method="GET" class="card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="search" class="label">Nomor transaksi</label>
                <input id="search" name="search" type="text" value="{{ request('search') }}" class="input" placeholder="Cari nomor">
            </div>
            <div>
                <label for="date_from" class="label">Dari tanggal</label>
                <input id="date_from" name="date_from" type="date" value="{{ request('date_from') }}" class="input">
            </div>
            <div>
                <label for="date_to" class="label">Sampai tanggal</label>
                <input id="date_to" name="date_to" type="date" value="{{ request('date_to') }}" class="input">
            </div>
            <div>
                <label for="kasir_id" class="label">Kasir</label>
                <select id="kasir_id" name="kasir_id" class="input">
                    <option value="">Semua kasir</option>
                    @foreach($kasirs as $kasir)
                        <option value="{{ $kasir->id }}" @selected(request('kasir_id') == $kasir->id)>{{ $kasir->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Lunas</option>
                    <option value="PENDING" @selected(request('status') === 'PENDING')>Pending</option>
                    <option value="VOID" @selected(request('status') === 'VOID')>Void</option>
                </select>
            </div>
        </div>
        <div class="mt-3 flex justify-end gap-2">
            @if(request()->hasAny(['search', 'date_from', 'date_to', 'kasir_id', 'status']))
                <a href="{{ route('pemilik.transaksi.index') }}" class="btn-ghost">Reset</a>
            @endif
            <button type="submit" class="btn-dark">Terapkan Filter</button>
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No Transaksi</th>
                        <th>Waktu</th>
                        <th>Kasir</th>
                        <th class="text-right">Total</th>
                        <th class="text-center">Metode</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Duplikat</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksis as $trx)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-700">{{ $trx->nomor }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $trx->waktu->format('d/m/Y H:i') }}</td>
                            <td class="text-slate-700">{{ $trx->kasir->nama }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($trx->total, 0, ',', '.') }}</td>
                            <td class="text-center">
                                @if($trx->pembayaran)
                                    <x-status-badge :status="$trx->pembayaran->metode" />
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="text-center"><x-status-badge :status="$trx->status_bayar" /></td>
                            <td class="text-center">
                                @if($trx->diduga_duplikat)
                                    <span class="badge bg-rose-50 text-rose-700 ring-rose-200">Ya</span>
                                @else
                                    <span class="text-xs text-slate-400">Tidak</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('pemilik.transaksi.show', $trx) }}" class="btn-secondary btn-sm">Detail</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="receipt" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Tidak ada transaksi</p>
                                    <p class="mt-1 text-sm text-slate-500">Ubah filter atau rentang tanggal.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $transaksis->links() }}</div>
    </section>
</div>
@endsection
