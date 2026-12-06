@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="{{ route('pemilik.pengguna.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar pengguna</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Tambah pengguna baru</h2>
        <p class="mt-1 text-sm text-slate-500">Buat akun untuk kasir, admin gudang, atau pemilik lain.</p>
    </div>

    <form method="POST" action="{{ route('pemilik.pengguna.store') }}" class="card overflow-hidden">
        @csrf
        <div class="space-y-4 p-5 sm:p-6">
            <div>
                <label for="nama" class="label">Nama lengkap</label>
                <input id="nama" name="nama" type="text" required maxlength="100" value="{{ old('nama') }}" class="input" autocomplete="name">
                @error('nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="username" class="label">Username</label>
                    <input id="username" name="username" type="text" required maxlength="50" value="{{ old('username') }}" class="input" autocomplete="username" autocapitalize="none">
                    <p class="helper mt-1">Huruf, angka, garis bawah, atau tanda hubung.</p>
                    @error('username')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="peran" class="label">Peran</label>
                    <select id="peran" name="peran" required class="input">
                        <option value="">Pilih peran</option>
                        <option value="kasir" @selected(old('peran') === 'kasir')>Kasir</option>
                        <option value="admin_gudang" @selected(old('peran') === 'admin_gudang')>Admin Gudang</option>
                        <option value="pemilik" @selected(old('peran') === 'pemilik')>Pemilik</option>
                    </select>
                    @error('peran')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" required minlength="8" class="input" autocomplete="new-password">
                    <p class="helper mt-1">Minimal 8 karakter.</p>
                    @error('password')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="input" autocomplete="new-password">
                </div>
            </div>

            <label for="aktif" class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" name="aktif" id="aktif" value="1" @checked(old('aktif', true)) class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Akun aktif dan dapat login
            </label>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
            <a href="{{ route('pemilik.pengguna.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Pengguna</button>
        </div>
    </form>
</div>
@endsection
