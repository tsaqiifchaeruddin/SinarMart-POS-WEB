@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="{{ route('pemilik.pengguna.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar pengguna</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Edit pengguna</h2>
        <p class="mt-1 text-sm text-slate-500">{{ $pengguna->nama }} · {{ '@' . $pengguna->username }}</p>
    </div>

    <form method="POST" action="{{ route('pemilik.pengguna.update', $pengguna) }}" class="card overflow-hidden">
        @csrf
        @method('PUT')
        <div class="space-y-4 p-5 sm:p-6">
            <div>
                <label for="nama" class="label">Nama lengkap</label>
                <input id="nama" name="nama" type="text" required maxlength="100" value="{{ old('nama', $pengguna->nama) }}" class="input" autocomplete="name">
                @error('nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="username" class="label">Username</label>
                    <input id="username" name="username" type="text" required maxlength="50" value="{{ old('username', $pengguna->username) }}" class="input" autocomplete="username" autocapitalize="none">
                    @error('username')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="peran" class="label">Peran</label>
                    <select id="peran" name="peran" required class="input">
                        <option value="kasir" @selected(old('peran', $pengguna->peran->value) === 'kasir')>Kasir</option>
                        <option value="admin_gudang" @selected(old('peran', $pengguna->peran->value) === 'admin_gudang')>Admin Gudang</option>
                        <option value="pemilik" @selected(old('peran', $pengguna->peran->value) === 'pemilik')>Pemilik</option>
                    </select>
                    @error('peran')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-semibold text-slate-800">Ganti password <span class="font-normal text-slate-500">(opsional)</span></h3>
                <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label">Password baru</label>
                        <input id="password" name="password" type="password" minlength="8" class="input" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah">
                        @error('password')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Konfirmasi password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password">
                    </div>
                </div>
            </div>

            <label for="aktif" class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" name="aktif" id="aktif" value="1" @checked(old('aktif', $pengguna->aktif)) class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Akun aktif dan dapat login
            </label>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
            <a href="{{ route('pemilik.pengguna.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
