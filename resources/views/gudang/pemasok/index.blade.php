@extends('layouts.app')

@section('title', 'Data Pemasok')

@section('content')
<div class="page-wrap">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Data pemasok</h2>
            <p class="mt-1 text-sm text-slate-500">Kelola pemasok untuk pesanan pembelian dan penerimaan barang.</p>
        </div>
        <a href="{{ route('gudang.pemasok.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Pemasok</a>
    </div>

    <form method="GET" class="card p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="search" class="label">Cari pemasok</label>
                <input id="search" name="search" type="text" value="{{ request('search') }}" class="input" placeholder="Nama, kode, atau kontak">
            </div>
            <button type="submit" class="btn-dark">Filter</button>
            @if(request('search'))
                <a href="{{ route('gudang.pemasok.index') }}" class="btn-ghost">Reset</a>
            @endif
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Pemasok</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th class="text-center">Pesanan</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pemasoks as $pemasok)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-700">{{ $pemasok->kode }}</td>
                            <td class="font-medium text-slate-900">{{ $pemasok->nama }}</td>
                            <td class="text-slate-600">{{ $pemasok->kontak ?: '-' }}</td>
                            <td class="max-w-xs truncate text-slate-500">{{ $pemasok->alamat ?: '-' }}</td>
                            <td class="text-center">{{ $pemasok->pesanan_count }}</td>
                            <td class="text-center">
                                @if($pemasok->aktif)
                                    <x-status-badge status="DISETUJUI" label="Aktif" />
                                @else
                                    <x-status-badge status="TERTUTUP" label="Nonaktif" />
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('gudang.pemasok.edit', $pemasok) }}" class="btn-secondary btn-sm">Edit</a>
                                    @if($pemasok->aktif)
                                        <form method="POST" action="{{ route('gudang.pemasok.nonaktifkan', $pemasok) }}" onsubmit="return confirm('Nonaktifkan pemasok ini?')">
                                            @csrf
                                            <button type="submit" class="btn-ghost btn-sm text-rose-600">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="users" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Belum ada pemasok</p>
                                    <p class="mt-1 text-sm text-slate-500">Tambahkan pemasok untuk membuat pesanan pembelian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $pemasoks->links() }}</div>
    </section>
</div>
@endsection
