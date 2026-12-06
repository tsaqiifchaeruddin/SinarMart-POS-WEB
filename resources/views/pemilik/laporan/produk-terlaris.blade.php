@extends('layouts.app')

@section('title', 'Produk Terlaris')

@section('content')
<div class="page-wrap max-w-5xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Produk terlaris</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $dateFrom->format('d/m/Y') }} — {{ $dateTo->format('d/m/Y') }}</p>
        </div>
        <button type="button" onclick="window.print()" class="no-print btn-secondary">Cetak</button>
    </div>

    <form method="GET" class="no-print card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_180px_auto]">
            <div>
                <label for="date_from" class="label">Dari tanggal</label>
                <input id="date_from" name="date_from" type="date" value="{{ request('date_from', $dateFrom->format('Y-m-d')) }}" class="input">
            </div>
            <div>
                <label for="date_to" class="label">Sampai tanggal</label>
                <input id="date_to" name="date_to" type="date" value="{{ request('date_to', $dateTo->format('Y-m-d')) }}" class="input">
            </div>
            <div>
                <label for="period" class="label">Periode</label>
                <select id="period" name="period" class="input">
                    <option value="harian" @selected($period === 'harian')>Harian</option>
                    <option value="mingguan" @selected($period === 'mingguan')>Mingguan</option>
                    <option value="bulanan" @selected($period === 'bulanan')>Bulanan</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-dark">Terapkan</button>
                @if(request()->hasAny(['date_from', 'date_to', 'period']))
                    <a href="{{ route('pemilik.laporan.produk-terlaris') }}" class="btn-ghost">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="section-title">Peringkat produk</h3>
                <p class="helper mt-0.5">Berdasarkan qty terjual pada periode terpilih.</p>
            </div>
            <span class="badge bg-slate-100 text-slate-600 ring-slate-200">{{ $produk->count() }} produk</span>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-14 text-center">#</th>
                        <th>Barang</th>
                        <th class="text-center">Qty Terjual</th>
                        <th class="text-right">Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($produk as $item)
                        <tr>
                            <td class="text-center">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full {{ $loop->iteration <= 3 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }} text-xs font-bold">
                                    {{ $loop->iteration }}
                                </span>
                            </td>
                            <td>
                                <p class="font-medium text-slate-900">{{ $item->nama_barang }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $item->kode_barang }}</p>
                            </td>
                            <td class="text-center font-semibold text-slate-900">{{ number_format($item->qty, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($item->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="chart" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Belum ada penjualan</p>
                                    <p class="mt-1 text-sm text-slate-500">Ubah periode atau rentang tanggal.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
