@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
<div class="mx-auto max-w-lg space-y-5">
    <div>
        <a href="{{ route('gudang.kategori.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Tambah kategori</h2>
    </div>

    <form method="POST" action="{{ route('gudang.kategori.store') }}" class="card p-5 sm:p-6">
        @csrf
        <label for="nama" class="label">Nama kategori</label>
        <input id="nama" name="nama" type="text" required maxlength="100" value="{{ old('nama') }}" class="input" placeholder="mis. Makanan Instan">
        @error('nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror

        <div class="mt-5 flex justify-end gap-2">
            <a href="{{ route('gudang.kategori.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan</button>
        </div>
    </form>
</div>
@endsection
