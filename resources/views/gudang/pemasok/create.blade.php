@extends('layouts.app')

@section('title', 'Tambah Pemasok')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="{{ route('gudang.pemasok.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Tambah pemasok</h2>
        <p class="mt-1 text-sm text-slate-500">Data pemasok dipakai pada pesanan pembelian dan penerimaan barang.</p>
    </div>

    <form method="POST" action="{{ route('gudang.pemasok.store') }}" class="card overflow-hidden">
        @csrf
        <div class="space-y-4 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="label">Kode pemasok</label>
                    <input id="kode" name="kode" type="text" required maxlength="20" value="{{ old('kode', $nextKode) }}" class="input" autocapitalize="characters">
                    @error('kode')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="kontak" class="label">Kontak <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="kontak" name="kontak" type="text" maxlength="50" value="{{ old('kontak') }}" class="input" placeholder="Telepon / WA">
                    @error('kontak')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="nama" class="label">Nama pemasok</label>
                <input id="nama" name="nama" type="text" required maxlength="150" value="{{ old('nama') }}" class="input">
                @error('nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="alamat" class="label">Alamat <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="500" class="input">{{ old('alamat') }}</textarea>
                @error('alamat')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <label for="aktif" class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" name="aktif" id="aktif" value="1" @checked(old('aktif', true)) class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Pemasok aktif
            </label>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
            <a href="{{ route('gudang.pemasok.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Pemasok</button>
        </div>
    </form>
</div>
@endsection
