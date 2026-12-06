@extends('layouts.app')

@section('title', 'Edit Barang')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('gudang.barang.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar barang</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Edit {{ $barang->nama }}</h2>
        <p class="mt-1 font-mono text-sm text-slate-500">{{ $barang->kode }}</p>
    </div>

    @if(! $canManagePrice)
        <div class="flash border-amber-200 bg-amber-50 text-amber-800">
            <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <p>Harga jual dan stok minimum hanya dapat diubah oleh Pemilik. Perubahan Anda pada data lain tetap disimpan.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('gudang.barang.update', $barang) }}" class="card overflow-hidden">
        @csrf
        @method('PUT')
        <div class="space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="label">Kode barang</label>
                    <input type="text" name="kode" id="kode" required maxlength="50" value="{{ old('kode', $barang->kode) }}" class="input" autocapitalize="characters">
                    @error('kode')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="barcode" class="label">Barcode <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="barcode" id="barcode" maxlength="100" value="{{ old('barcode', $barang->barcode) }}" class="input">
                    @error('barcode')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="nama" class="label">Nama barang</label>
                <input type="text" name="nama" id="nama" required maxlength="150" value="{{ old('nama', $barang->nama) }}" class="input">
                @error('nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kategori_id" class="label">Kategori</label>
                    <select name="kategori_id" id="kategori_id" required class="input">
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}" @selected(old('kategori_id', $barang->kategori_id) == $kat->id)>{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                    @error('kategori_id')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="satuan" class="label">Satuan</label>
                    <input type="text" name="satuan" id="satuan" required maxlength="20" value="{{ old('satuan', $barang->satuan) }}" class="input">
                    @error('satuan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="harga_beli" class="label">Harga beli</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                        <input type="number" name="harga_beli" id="harga_beli" required min="0" step="100" value="{{ old('harga_beli', $barang->harga_beli) }}" class="input pl-12" inputmode="numeric">
                    </div>
                    @error('harga_beli')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                @if($canManagePrice)
                    <div>
                        <label for="harga_jual" class="label">Harga jual</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                            <input type="number" name="harga_jual" id="harga_jual" required min="0" step="100" value="{{ old('harga_jual', $barang->harga_jual) }}" class="input pl-12" inputmode="numeric">
                        </div>
                        @error('harga_jual')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-medium text-slate-700">Harga jual saat ini</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">
                            {{ $barang->harga_jual > 0 ? 'Rp' . number_format($barang->harga_jual, 0, ',', '.') : 'Belum diatur' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Hanya Pemilik yang dapat mengubah harga jual.</p>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="stok" class="label">Stok saat ini</label>
                    <input type="number" name="stok" id="stok" required min="0" value="{{ old('stok', $barang->stok) }}" class="input" inputmode="numeric">
                    @error('stok')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                @if($canManagePrice)
                    <div>
                        <label for="stok_minimum" class="label">Stok minimum</label>
                        <input type="number" name="stok_minimum" id="stok_minimum" required min="0" value="{{ old('stok_minimum', $barang->stok_minimum) }}" class="input" inputmode="numeric">
                        @error('stok_minimum')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-medium text-slate-700">Stok minimum</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $barang->stok_minimum }}</p>
                        <p class="mt-1 text-xs text-slate-500">Hanya Pemilik yang dapat mengubah batas ini.</p>
                    </div>
                @endif
            </div>

            <label for="aktif" class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" name="aktif" id="aktif" value="1" @checked(old('aktif', $barang->aktif)) class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Barang aktif dan dapat dijual
            </label>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
            <a href="{{ route('gudang.barang.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
