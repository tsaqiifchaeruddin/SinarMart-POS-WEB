@extends('layouts.app')

@section('title', 'Struk Transaksi')

@section('content')
<div class="mx-auto max-w-md">
    <div class="no-print mb-4 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
            <x-icon name="check" class="h-8 w-8" />
        </div>
        <h2 class="mt-3 text-xl font-bold tracking-tight text-slate-900">Pembayaran berhasil</h2>
        <p class="mt-1 text-sm text-slate-500">{{ $data['nomor'] }} · {{ $data['tanggal'] }}</p>
    </div>

    <div class="print-area rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
        @include('kasir.transaksi.partials.receipt', ['data' => $data])
    </div>

    <div class="no-print mt-5 grid grid-cols-2 gap-2">
        <button onclick="window.print()" class="btn-primary">
            <x-icon name="receipt" class="h-4 w-4" /> Cetak
        </button>
        <a href="{{ route('kasir.transaksi.print', ['transaksi' => $transaksi, 'salinan' => 1]) }}" target="_blank" class="btn-secondary">
            Salinan
        </a>
    </div>
    <div class="no-print mt-2 grid grid-cols-2 gap-2">
        <a href="{{ route('kasir.transaksi.create') }}" class="btn-dark">Transaksi Baru</a>
        <a href="{{ route('kasir.dashboard') }}" class="btn-ghost bg-slate-100">Dashboard</a>
    </div>

    <p class="no-print mt-4 text-center text-xs text-slate-500">
        Untuk printer thermal 58 mm, pilih tombol Cetak. Ukuran kertas diatur otomatis.
    </p>
</div>
@endsection
