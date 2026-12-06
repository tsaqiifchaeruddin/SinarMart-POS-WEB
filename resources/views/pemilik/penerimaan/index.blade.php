@extends('layouts.app')

@section('title', 'Verifikasi Penerimaan')

@section('content')
<div class="page-wrap">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Verifikasi penerimaan</h2>
        <p class="mt-1 text-sm text-slate-500">Setujui barang masuk dari pemasok. Persetujuan menambah stok dan memperbarui harga beli.</p>
    </div>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No Penerimaan</th>
                        <th>Faktur</th>
                        <th>Tanggal</th>
                        <th>Pemasok</th>
                        <th class="text-right">Nilai</th>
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
                            <td class="font-medium text-slate-900">{{ $penerimaan->pemasok->nama }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($penerimaan->totalNilai(), 0, ',', '.') }}</td>
                            <td class="text-center"><x-status-badge :status="$penerimaan->status" /></td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('pemilik.penerimaan.show', $penerimaan) }}" class="btn-secondary btn-sm">Tinjau</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="truck" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Tidak ada penerimaan</p>
                                    <p class="mt-1 text-sm text-slate-500">Penerimaan dari gudang akan muncul di sini.</p>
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
