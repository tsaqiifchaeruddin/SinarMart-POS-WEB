@extends('layouts.app')

@section('title', 'Manajemen Retur')

@section('content')
<div class="page-wrap">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Manajemen retur</h2>
        <p class="mt-1 text-sm text-slate-500">Tinjau pengajuan retur kasir. Persetujuan akan mengembalikan stok dan mencatat refund.</p>
    </div>

    <form method="GET" class="card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_200px_auto]">
            <div>
                <label for="search" class="label">Cari</label>
                <input id="search" name="search" type="text" value="{{ request('search') }}" class="input" placeholder="Nomor retur atau transaksi">
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="MENUNGGU" @selected(request('status') === 'MENUNGGU')>Menunggu</option>
                    <option value="DISETUJUI" @selected(request('status') === 'DISETUJUI')>Disetujui</option>
                    <option value="DITOLAK" @selected(request('status') === 'DITOLAK')>Ditolak</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-dark">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('pemilik.retur.index') }}" class="btn-ghost">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No Retur</th>
                        <th>Transaksi</th>
                        <th>Waktu</th>
                        <th>Kasir</th>
                        <th class="text-right">Refund</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returs as $retur)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-700">{{ $retur->nomor }}</td>
                            <td class="font-mono text-xs text-slate-600">{{ $retur->trx_nomor }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $retur->waktu->format('d/m/Y H:i') }}</td>
                            <td class="text-slate-700">{{ $retur->kasir?->nama ?? $retur->kasir_nama }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($retur->total_refund, 0, ',', '.') }}</td>
                            <td class="text-center"><x-status-badge :status="$retur->status" /></td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('pemilik.retur.show', $retur) }}" class="btn-secondary btn-sm">Tinjau</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="return" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Tidak ada retur</p>
                                    <p class="mt-1 text-sm text-slate-500">Ubah filter untuk melihat retur lainnya.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $returs->links() }}</div>
    </section>
</div>
@endsection
