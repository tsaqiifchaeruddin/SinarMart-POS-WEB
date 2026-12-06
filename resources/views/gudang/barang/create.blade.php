@extends('layouts.app')

@section('title', 'Tambah Barang')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('gudang.barang.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar barang</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Tambah barang baru</h2>
        <p class="mt-1 text-sm text-slate-500">Lengkapi identitas barang. Penetapan harga jual dan stok minimum dilakukan Pemilik.</p>
    </div>

    @if(! $canManagePrice)
        <div class="flash border-amber-200 bg-amber-50 text-amber-800">
            <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <p>Sebagai Admin Gudang, Anda dapat menambah barang tanpa harga jual. Pemilik akan menetapkan harga jual dan batas stok minimum.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('gudang.barang.store') }}" class="card overflow-hidden">
        @csrf
        <div class="space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="label">Kode barang</label>
                    <input type="text" name="kode" id="kode" required maxlength="50" value="{{ old('kode') }}" class="input" placeholder="mis. BRG-001" autocapitalize="characters">
                    @error('kode')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="barcode" class="label">Barcode <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="barcode" id="barcode" maxlength="100" value="{{ old('barcode') }}" class="input" placeholder="Scan atau ketik barcode">
                    @error('barcode')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="nama" class="label">Nama barang</label>
                <input type="text" name="nama" id="nama" required maxlength="150" value="{{ old('nama') }}" class="input" placeholder="mis. Indomie Goreng">
                @error('nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kategori_id" class="label">Kategori</label>
                    <select name="kategori_id" id="kategori_id" required class="input">
                        <option value="">Pilih kategori</option>
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}" @selected(old('kategori_id') == $kat->id)>{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                    @error('kategori_id')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="satuan" class="label">Satuan</label>
                    <input type="text" name="satuan" id="satuan" required maxlength="20" value="{{ old('satuan', 'pcs') }}" class="input" placeholder="pcs, kg, liter">
                    @error('satuan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="harga_beli" class="label">Harga beli</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                        <input type="number" name="harga_beli" id="harga_beli" required min="0" step="100" value="{{ old('harga_beli', 0) }}" class="input pl-12" inputmode="numeric">
                    </div>
                    @error('harga_beli')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                @if($canManagePrice)
                    <div>
                        <label for="harga_jual" class="label">Harga jual</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                            <input type="number" name="harga_jual" id="harga_jual" required min="0" step="100" value="{{ old('harga_jual', 0) }}" class="input pl-12" inputmode="numeric">
                        </div>
                        @error('harga_jual')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-medium text-slate-700">Harga jual</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">Akan diisi Pemilik. Barang belum dapat dijual sebelum harga jual ditetapkan.</p>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="stok" class="label">Stok awal</label>
                    <input type="number" name="stok" id="stok" required min="0" value="{{ old('stok', 0) }}" class="input" inputmode="numeric">
                    @error('stok')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                @if($canManagePrice)
                    <div>
                        <label for="stok_minimum" class="label">Stok minimum</label>
                        <input type="number" name="stok_minimum" id="stok_minimum" required min="0" value="{{ old('stok_minimum', 0) }}" class="input" inputmode="numeric">
                        @error('stok_minimum')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-medium text-slate-700">Stok minimum</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">Batas peringatan stok ditetapkan Pemilik.</p>
                    </div>
                @endif
            </div>

            <label for="aktif" class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" name="aktif" id="aktif" value="1" @checked(old('aktif', true)) class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Barang aktif dan dapat dijual
            </label>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
            <a href="{{ route('gudang.barang.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Barang</button>
        </div>
    </form>
</div>
@endsection
