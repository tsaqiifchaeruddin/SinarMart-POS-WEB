@extends('layouts.app')

@section('title', 'Dashboard Kasir')

@section('content')
<div class="page-wrap max-w-6xl">
    @include('kasir.partials.offline-queue')

    @if($shift)
        <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 via-emerald-700 to-slate-950 p-5 text-white shadow-xl shadow-emerald-950/10 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold ring-1 ring-white/20">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-300"></span>
                        Shift berjalan
                    </span>
                    <h2 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Siap melayani penjualan</h2>
                    <p class="mt-1 text-sm text-emerald-100">Dibuka {{ $shift->waktu_buka->translatedFormat('d F Y, H:i') }} oleh {{ $shift->kasir->nama }}.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('kasir.transaksi.create') }}" class="btn bg-white text-emerald-800 shadow-lg shadow-emerald-950/20 hover:bg-emerald-50">
                        <x-icon name="cart" class="h-4 w-4" /> Transaksi Baru
                    </a>
                    <a href="{{ route('kasir.shift.tutup.form') }}" class="btn border border-white/20 bg-white/10 text-white hover:bg-white/20">
                        Tutup Shift
                    </a>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                    <p class="text-xs text-emerald-100">Modal Awal</p>
                    <p class="mt-1 text-lg font-bold">Rp{{ number_format($shift->modal_awal, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                    <p class="text-xs text-emerald-100">Penjualan Tunai</p>
                    <p class="mt-1 text-lg font-bold">Rp{{ number_format($shift->total_tunai, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                    <p class="text-xs text-emerald-100">Non-Tunai</p>
                    <p class="mt-1 text-lg font-bold">Rp{{ number_format($shift->total_nontunai, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                    <p class="text-xs text-emerald-100">Transaksi</p>
                    <p class="mt-1 text-lg font-bold">{{ $shift->jumlah_transaksi }}</p>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/15 bg-slate-950/20 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold">Kas di laci saat ini</p>
                    <p class="text-xs text-emerald-100">Modal + tunai − refund + setor − ambil</p>
                </div>
                <p class="text-2xl font-bold tracking-tight">Rp{{ number_format($shift->uangSeharusnya(), 0, ',', '.') }}</p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <section class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="section-title">Catat Mutasi Kas</h2>
                        <p class="helper mt-1">Setor menambah uang di laci. Ambil memerlukan persetujuan Pemilik.</p>
                    </div>
                    <x-icon name="banknotes" class="h-6 w-6 text-emerald-600" />
                </div>

                <form method="POST" action="{{ route('kasir.shift.mutasi') }}" class="mt-4 space-y-3" x-data="{ tipe: 'SETOR' }">
                    @csrf
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-semibold transition" :class="tipe === 'SETOR' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500'">
                            <input type="radio" name="tipe" value="SETOR" class="sr-only" x-model="tipe"> Setor
                        </label>
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-semibold transition" :class="tipe === 'AMBIL' ? 'bg-white text-rose-700 shadow-sm' : 'text-slate-500'">
                            <input type="radio" name="tipe" value="AMBIL" class="sr-only" x-model="tipe"> Ambil
                        </label>
                    </div>

                    <div>
                        <label for="jumlah" class="label">Jumlah</label>
                        <input id="jumlah" name="jumlah" type="number" min="1" step="1000" required value="{{ old('jumlah') }}" class="input" placeholder="Nominal mutasi">
                        @error('mutasi')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="alasan" class="label">Alasan</label>
                        <input id="alasan" name="alasan" type="text" maxlength="255" required value="{{ old('alasan') }}" class="input" placeholder="Contoh: setor hasil penjualan pagi">
                    </div>

                    <div x-show="tipe === 'AMBIL'" x-cloak x-transition class="space-y-3 rounded-xl border border-rose-200 bg-rose-50 p-3">
                        <p class="text-xs font-medium text-rose-800">Persetujuan Pemilik wajib untuk mengambil kas.</p>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <input name="owner_username" type="text" :required="tipe === 'AMBIL'" class="input" placeholder="Username Pemilik" autocomplete="off" autocapitalize="none">
                            <input name="owner_password" type="password" :required="tipe === 'AMBIL'" class="input" placeholder="Password Pemilik" autocomplete="off">
                        </div>
                    </div>

                    <button type="submit" class="btn-dark w-full">Simpan Mutasi</button>
                </form>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="section-title">Mutasi Kas Shift Ini</h2>
                        <p class="helper mt-0.5">Riwayat uang masuk dan keluar.</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($shift->mutasiKas()->orderByDesc('waktu')->get() as $mutasi)
                        <div class="flex items-start justify-between gap-3 px-5 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $mutasi->alasan }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $mutasi->waktu->format('H:i') }} · {{ $mutasi->tipe->value }} · disetujui {{ $mutasi->disetujui_oleh }}</p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold {{ $mutasi->tipe->value === 'SETOR' ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $mutasi->tipe->value === 'SETOR' ? '+' : '−' }}Rp{{ number_format($mutasi->jumlah, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center">
                            <x-icon name="banknotes" class="mx-auto h-8 w-8 text-slate-300" />
                            <p class="mt-2 text-sm text-slate-500">Belum ada mutasi kas.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @else
        <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-amber-500 via-orange-600 to-slate-950 p-7 text-white shadow-xl shadow-orange-950/10 sm:p-10">
            <div class="max-w-xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold ring-1 ring-white/20">Shift belum dibuka</span>
                <h2 class="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">Buka shift sebelum melayani penjualan</h2>
                <p class="mt-2 text-sm text-amber-100">Masukkan modal awal laci. Semua transaksi kasir akan tercatat pada shift ini.</p>
                <a href="{{ route('kasir.shift.buka.form') }}" class="btn mt-6 bg-white text-orange-800 hover:bg-orange-50">
                    Buka Shift Sekarang
                </a>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <a href="{{ route('kasir.transaksi.create') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700"><x-icon name="cart" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Transaksi Baru</h3>
            <p class="mt-1 text-sm text-slate-500">Mulai penjualan, hitung total, dan cetak struk.</p>
        </a>
        <a href="{{ route('kasir.retur.create') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-100 text-sky-700"><x-icon name="return" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Retur Barang</h3>
            <p class="mt-1 text-sm text-slate-500">Ajukan pengembalian maksimal 48 jam setelah pembelian.</p>
        </a>
        <a href="{{ route('kasir.shift.tutup.form') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-700"><x-icon name="clock" /></div>
            <h3 class="mt-4 font-semibold text-slate-900">Tutup Shift</h3>
            <p class="mt-1 text-sm text-slate-500">Hitung uang fisik dan catat selisih kas.</p>
        </a>
    </div>
</div>
@endsection
