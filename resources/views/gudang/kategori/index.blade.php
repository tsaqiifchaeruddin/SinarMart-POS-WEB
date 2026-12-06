@extends('layouts.app')

@section('title', 'Kategori Barang')

@section('content')
<div class="page-wrap max-w-4xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Kategori barang</h2>
            <p class="mt-1 text-sm text-slate-500">Kelompokkan barang agar pencarian dan laporan lebih rapi.</p>
        </div>
        <a href="{{ route('gudang.kategori.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Kategori</a>
    </div>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th class="text-center">Jumlah Barang</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kategoris as $kategori)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $kategori->nama }}</td>
                            <td class="text-center">{{ $kategori->barang_count }}</td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('gudang.kategori.edit', $kategori) }}" class="btn-secondary btn-sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-12 text-center text-sm text-slate-500">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $kategoris->links() }}</div>
    </section>
</div>
@endsection
