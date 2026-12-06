@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="page-wrap max-w-4xl">
    <div>
        <h2 class="text-xl font-bold tracking-tight text-slate-900">Profil Saya</h2>
        <p class="mt-1 text-sm text-slate-500">Perbarui identitas dan password akun yang Anda gunakan.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="card p-5 sm:p-6">
            <h3 class="section-title">Informasi Akun</h3>
            <p class="helper mt-1">Nama ini tampil pada transaksi, retur, dan audit log.</p>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="nama" class="label">Nama Lengkap</label>
                    <input id="nama" name="nama" type="text" required maxlength="100" value="{{ old('nama', $user->nama) }}" class="input">
                    @error('nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="username" class="label">Username</label>
                    <input id="username" name="username" type="text" required maxlength="50" value="{{ old('username', $user->username) }}" class="input" autocomplete="username" autocapitalize="none" spellcheck="false">
                    @error('username')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                    Peran akun: <strong class="text-slate-900">{{ $user->peran->label() }}</strong>. Peran hanya dapat diubah Pemilik melalui menu Pengguna.
                </div>

                <button type="submit" class="btn-primary">Simpan Profil</button>
            </form>
        </div>

        <div class="card p-5 sm:p-6">
            <h3 class="section-title">Ganti Password</h3>
            <p class="helper mt-1">Gunakan minimal 8 karakter. Anda akan tetap masuk setelah password diganti.</p>

            <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="label">Password Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required class="input" autocomplete="current-password">
                    @error('current_password')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="label">Password Baru</label>
                    <input id="password" name="password" type="password" required minlength="8" class="input" autocomplete="new-password">
                    @error('password')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="input" autocomplete="new-password">
                </div>

                <button type="submit" class="btn-dark">Perbarui Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
