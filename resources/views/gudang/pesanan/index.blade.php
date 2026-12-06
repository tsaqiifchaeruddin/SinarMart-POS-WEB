@extends('layouts.app')

@section('title', 'Pesanan Pembelian')

@section('content')
<div class="page-wrap">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Pesanan pembelian</h2>
            <p class="mt-1 text-sm text-slate-500">Buat PO ke pemasok, tandai sudah dikirim, lalu catat penerimaan barangnya.</p>
        </div>
        <a href="{{ route('gudang.pesanan.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat Pesanan</a>
    </div>

    <form method="GET" class="card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_200px_auto]">
            <div>
                <label for="search" class="label">Cari</label>
                <input id="search" name="search" type="text" value="{{ request('search') }}" class="input" placeholder="Nomor PO atau nama pemasok">
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="DRAFT" @selected(request('status') === 'DRAFT')>Draft</option>
                    <option value="DIKIRIM" @selected(request('status') === 'DIKIRIM')>Dikirim</option>
                    <option value="DITERIMA" @selected(request('status') === 'DITERIMA')>Diterima</option>
                    <option value="BATAL" @selected(request('status') === 'BATAL')>Batal</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-dark">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('gudang.pesanan.index') }}" class="btn-ghost">Reset</a>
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
                        <th>Tanggal</th>
                        <th>Pemasok</th>
                        <th class="text-center">Item</th>
                        <th class="text-right">Total</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pesanans as $pesanan)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-700">{{ $pesanan->nomor }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $pesanan->tanggal->format('d/m/Y') }}</td>
                            <td class="font-medium text-slate-900">{{ $pesanan->pemasok->nama }}</td>
                            <td class="text-center">{{ $pesanan->details->sum('qty') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($pesanan->total, 0, ',', '.') }}</td>
                            <td class="text-center"><x-status-badge :status="$pesanan->status" /></td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('gudang.pesanan.show', $pesanan) }}" class="btn-secondary btn-sm">Detail</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="clipboard" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Belum ada pesanan pembelian</p>
                                    <p class="mt-1 text-sm text-slate-500">Buat pesanan untuk pemasok berdasarkan kebutuhan stok.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $pesanans->links() }}</div>
    </section>
</div>
@endsection
