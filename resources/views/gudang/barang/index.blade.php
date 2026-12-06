@extends('layouts.app')

@section('title', 'Kelola Barang')

@section('content')
<div class="page-wrap">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">{{ auth()->user()->isPemilik() ? 'Kelola harga & stok minimum' : 'Kelola barang' }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ auth()->user()->isPemilik()
                    ? 'Tetapkan harga jual dan batas peringatan stok. Barang baru dari Admin Gudang menunggu harga dari Anda.'
                    : 'Master data barang, harga, dan batas stok minimum.' }}
            </p>
        </div>
        @if(auth()->user()->isAdminGudang())
            <div class="flex gap-2">
                <a href="{{ route('gudang.kategori.index') }}" class="btn-secondary">Kategori</a>
                <a href="{{ route('gudang.barang.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Barang</a>
            </div>
        @endif
    </div>

    <form method="GET" class="card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_180px_180px_auto]">
            <div>
                <label for="search" class="label">Cari barang</label>
                <input type="text" id="search" name="search" value="{{ request('search') }}" class="input" placeholder="Kode, nama, atau barcode">
            </div>
            <div>
                <label for="kategori_id" class="label">Kategori</label>
                <select id="kategori_id" name="kategori_id" class="input">
                    <option value="">Semua kategori</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected(request('kategori_id') == $kat->id)>{{ $kat->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-dark flex-1 lg:flex-none">Filter</button>
                @if(request()->hasAny(['search', 'kategori_id', 'status']))
                    <a href="{{ route('gudang.barang.index') }}" class="btn-ghost px-3">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th class="text-right">Harga Beli</th>
                        <th class="text-right">Harga Jual</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($barangs as $barang)
                        <tr>
                            <td>
                                <p class="font-mono text-xs font-semibold text-slate-700">{{ $barang->kode }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $barang->barcode ?: 'Tanpa barcode' }}</p>
                            </td>
                            <td>
                                <p class="font-medium text-slate-900">{{ $barang->nama }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">per {{ $barang->satuan }}</p>
                            </td>
                            <td class="text-slate-600">{{ $barang->kategori?->nama ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right text-slate-600">Rp{{ number_format($barang->harga_beli, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if($barang->harga_jual > 0)
                                    <span class="font-semibold text-slate-900">Rp{{ number_format($barang->harga_jual, 0, ',', '.') }}</span>
                                @else
                                    <span class="badge bg-amber-50 text-amber-700 ring-amber-200">Belum diatur</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="font-semibold {{ $barang->isLowStock() ? 'text-rose-600' : 'text-slate-700' }}">{{ $barang->stok }}</span>
                                <span class="block text-[11px] text-slate-400">min. {{ $barang->stok_minimum }}</span>
                            </td>
                            <td class="text-center">
                                @if($barang->aktif)
                                    <x-status-badge status="DISETUJUI" label="Aktif" />
                                @else
                                    <x-status-badge status="TERTUTUP" label="Nonaktif" />
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('gudang.barang.edit', $barang) }}" class="btn-secondary btn-sm">Edit</a>
                                    @if($barang->aktif)
                                        <form method="POST" action="{{ route('gudang.barang.nonaktifkan', $barang) }}" onsubmit="return confirm('Nonaktifkan barang ini?')">
                                            @csrf
                                            <button type="submit" class="btn-ghost btn-sm text-rose-600">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="box" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Belum ada barang</p>
                                    <p class="mt-1 text-sm text-slate-500">Tambahkan barang pertama atau ubah filter pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">
            {{ $barangs->links() }}
        </div>
    </section>
</div>
@endsection
