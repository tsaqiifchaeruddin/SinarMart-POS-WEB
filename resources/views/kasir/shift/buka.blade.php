@extends('layouts.app')

@section('title', 'Buka Shift')

@section('content')
<div class="mx-auto max-w-lg space-y-5">
    <div class="text-center sm:text-left">
        <span class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
            <span class="h-2 w-2 rounded-full bg-amber-500"></span> Shift belum aktif
        </span>
        <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Buka shift kasir</h2>
        <p class="mt-1 text-sm leading-relaxed text-slate-500">Masukkan modal awal yang ada di laci. Hitungan ini menjadi dasar perhitungan selisih saat shift ditutup.</p>
    </div>

    <form method="POST" action="{{ route('kasir.shift.buka') }}" class="card overflow-hidden">
        @csrf
        <div class="border-b border-slate-100 p-5 sm:p-6">
            <label for="modal_awal" class="label">Modal awal laci</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                <input type="number" name="modal_awal" id="modal_awal" required min="0" max="100000000" step="1000"
                       value="{{ old('modal_awal', 200000) }}"
                       class="input input-lg pl-12 text-lg font-semibold" inputmode="numeric">
            </div>
            @error('modal_awal')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            <p class="helper mt-2">Contoh: uang receh dan pecahan kecil untuk kembalian.</p>

            <div class="mt-4 grid grid-cols-2 gap-2">
                @foreach([100000, 200000, 300000, 500000] as $nominal)
                    <button type="button" onclick="document.getElementById('modal_awal').value = {{ $nominal }}"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                        Rp{{ number_format($nominal, 0, ',', '.') }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-3 bg-slate-50/70 p-5 sm:p-6">
            <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-600">
                <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" />
                <p>Pastikan tidak ada shift lain yang masih terbuka. Satu kasir hanya dapat memiliki satu shift aktif.</p>
            </div>
            <button type="submit" class="btn-primary w-full py-3">
                <x-icon name="check" class="h-4 w-4" /> Buka Shift
            </button>
        </div>
    </form>
</div>
@endsection
