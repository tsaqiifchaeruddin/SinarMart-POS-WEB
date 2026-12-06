@extends('layouts.app')

@section('title', 'Detail Retur')

@section('content')
<div class="page-wrap max-w-4xl">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('pemilik.retur.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar retur</a>
            <h2 class="mt-2 font-mono text-2xl font-bold tracking-tight text-slate-900">{{ $retur->nomor }}</h2>
            <p class="mt-1 text-sm text-slate-500">Transaksi {{ $retur->trx_nomor }} · diajukan {{ $retur->waktu->format('d/m/Y H:i') }}</p>
        </div>
        <x-status-badge :status="$retur->status" />
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h3 class="section-title">Informasi retur</h3>
            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Kasir</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $retur->kasir?->nama ?? $retur->kasir_nama }}</dd></div>
                <div><dt class="text-slate-500">Metode refund</dt><dd class="mt-0.5"><x-status-badge :status="$retur->metode_refund" /></dd></div>
                <div><dt class="text-slate-500">Diputuskan oleh</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $retur->disetujui_oleh ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Waktu keputusan</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $retur->waktu_approve?->format('d/m/Y H:i') ?? '-' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Alasan pengajuan</dt><dd class="mt-0.5 text-slate-800">{{ $retur->alasan }}</dd></div>
                @if($retur->catatan)
                    <div class="sm:col-span-2 rounded-xl bg-rose-50 px-3 py-2 text-rose-800 ring-1 ring-inset ring-rose-200"><dt class="text-xs font-semibold">Catatan penolakan</dt><dd class="mt-0.5">{{ $retur->catatan }}</dd></div>
                @endif
            </dl>
        </section>

        <section class="card p-5 sm:p-6">
            <h3 class="section-title">Total refund</h3>
            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Rp{{ number_format($retur->total_refund, 0, ',', '.') }}</p>
            <p class="helper mt-1">Dihitung dari qty retur × harga jual barang.</p>
            <div class="mt-4 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                Menyetujui retur akan menambah stok untuk barang berkondisi baik dan mencatat kerugian untuk barang rusak. Refund tunai masuk ke shift kasir yang sedang terbuka; bila tidak ada, refund tetap tercatat pada retur untuk diselesaikan manual.
            </div>
        </section>
    </div>

    <section class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="section-title">Rincian barang diretur</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Barang</th><th class="text-center">Qty</th><th class="text-center">Kondisi</th><th class="text-right">Harga Jual</th><th class="text-right">Refund</th></tr></thead>
                <tbody>
                    @foreach($retur->details as $detail)
                        <tr>
                            <td>
                                <p class="font-medium text-slate-900">{{ $detail->nama_barang }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $detail->kode_barang }}</p>
                            </td>
                            <td class="text-center">{{ $detail->qty }}</td>
                            <td class="text-center"><x-status-badge :status="$detail->kondisi" /></td>
                            <td class="whitespace-nowrap text-right text-slate-600">Rp{{ number_format($detail->harga_jual, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($detail->refund, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50">
                    <tr><td colspan="4" class="px-4 py-3 text-right text-sm font-semibold text-slate-600">Total refund</td><td class="px-4 py-3 text-right text-base font-bold text-slate-900">Rp{{ number_format($retur->total_refund, 0, ',', '.') }}</td></tr>
                </tfoot>
            </table>
        </div>
    </section>

    @if($retur->status === \App\Enums\StatusRetur::MENUNGGU)
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <form method="POST" action="{{ route('pemilik.retur.setujui', $retur) }}" class="card p-5 sm:p-6">
                @csrf
                <h3 class="section-title">Setujui retur</h3>
                <p class="helper mt-1">Stok akan diperbarui dan refund dicatat ke shift kasir.</p>
                <button type="submit" class="btn-primary mt-4 w-full" onclick="return confirm('Setujui retur ini?')">Setujui Retur</button>
            </form>

            <form method="POST" action="{{ route('pemilik.retur.tolak', $retur) }}" class="card p-5 sm:p-6">
                @csrf
                <h3 class="section-title">Tolak retur</h3>
                <div class="mt-3">
                    <label for="catatan" class="label">Alasan penolakan</label>
                    <textarea id="catatan" name="catatan" rows="3" required maxlength="500" class="input" placeholder="Jelaskan alasan retur ditolak">{{ old('catatan') }}</textarea>
                    @error('catatan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-danger mt-4 w-full">Tolak Retur</button>
            </form>
        </div>
    @endif
</div>
@endsection
