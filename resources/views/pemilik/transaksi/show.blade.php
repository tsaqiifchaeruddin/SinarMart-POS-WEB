@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
<div class="page-wrap max-w-4xl">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('pemilik.transaksi.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar transaksi</a>
            <h2 class="mt-2 font-mono text-2xl font-bold tracking-tight text-slate-900">{{ $transaksi->nomor }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $transaksi->waktu->translatedFormat('d F Y, H:i') }} · {{ $transaksi->kasir->nama }}</p>
        </div>
        <div class="flex items-center gap-2">
            <x-status-badge :status="$transaksi->status_bayar" />
            @if($transaksi->pembayaran)
                <x-status-badge :status="$transaksi->pembayaran->metode" />
            @endif
        </div>
    </div>

    @if($duplikat)
        <div class="flash border-rose-200 bg-rose-50 text-rose-800">
            <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
            <p>Transaksi ini memiliki item, waktu, dan kasir yang sama dengan <strong>{{ $duplikat->nomor }}</strong> ({{ $duplikat->waktu->format('d/m/Y H:i') }}).</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h3 class="section-title">Rincian transaksi</h3>
            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Kasir</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $transaksi->kasir->nama }}</dd></div>
                <div><dt class="text-slate-500">Shift</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $transaksi->shift?->waktu_buka->format('d/m/Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Waktu transaksi</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $transaksi->waktu->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-slate-500">Jumlah item</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $transaksi->details->sum('qty') }}</dd></div>
                @if($transaksi->diskon_manual > 0)
                    <div class="sm:col-span-2 rounded-xl bg-amber-50 px-3 py-2 text-amber-800 ring-1 ring-inset ring-amber-200">
                        Diskon manual Rp{{ number_format($transaksi->diskon_manual, 0, ',', '.') }} oleh {{ $transaksi->diskon_manual_oleh }} — {{ $transaksi->diskon_manual_alasan }}
                    </div>
                @endif
            </dl>
        </section>

        <section class="card p-5 sm:p-6">
            <h3 class="section-title">Ringkasan pembayaran</h3>
            @if($transaksi->pembayaran)
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Subtotal</dt><dd>Rp{{ number_format($transaksi->subtotal, 0, ',', '.') }}</dd></div>
                    @if($transaksi->diskon_otomatis > 0)<div class="flex justify-between gap-3 text-emerald-700"><dt>Diskon otomatis</dt><dd>−Rp{{ number_format($transaksi->diskon_otomatis, 0, ',', '.') }}</dd></div>@endif
                    @if($transaksi->diskon_manual > 0)<div class="flex justify-between gap-3 text-amber-700"><dt>Diskon manual</dt><dd>−Rp{{ number_format($transaksi->diskon_manual, 0, ',', '.') }}</dd></div>@endif
                    @if($transaksi->pajak_nominal > 0)<div class="flex justify-between gap-3 text-slate-600"><dt>Pajak</dt><dd>Rp{{ number_format($transaksi->pajak_nominal, 0, ',', '.') }}</dd></div>@endif
                    <div class="flex justify-between gap-3 border-t border-dashed border-slate-200 pt-3 text-base font-bold"><dt>Total</dt><dd>Rp{{ number_format($transaksi->total, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3 pt-1"><dt class="text-slate-500">{{ $transaksi->pembayaran->metode->label() }}</dt><dd>Rp{{ number_format($transaksi->pembayaran->metode === \App\Enums\MetodeBayar::TUNAI ? $transaksi->pembayaran->uang_diterima : $transaksi->pembayaran->nominal, 0, ',', '.') }}</dd></div>
                    @if($transaksi->pembayaran->metode === \App\Enums\MetodeBayar::TUNAI)
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Kembalian</dt><dd>Rp{{ number_format($transaksi->pembayaran->kembalian, 0, ',', '.') }}</dd></div>
                    @elseif($transaksi->pembayaran->referensi)
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Referensi</dt><dd class="text-right">{{ $transaksi->pembayaran->referensi }}</dd></div>
                    @endif
                </dl>
            @else
                <p class="mt-4 text-sm text-slate-500">Belum ada pembayaran.</p>
            @endif
        </section>
    </div>

    <section class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="section-title">Item transaksi</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Barang</th><th class="text-center">Qty</th><th class="text-right">Harga Jual</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody>
                    @foreach($transaksi->details as $detail)
                        <tr>
                            <td>
                                <p class="font-medium text-slate-900">{{ $detail->nama_barang }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $detail->kode_barang }}</p>
                            </td>
                            <td class="text-center">{{ $detail->qty }}</td>
                            <td class="whitespace-nowrap text-right text-slate-600">Rp{{ number_format($detail->harga_jual, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($duplikat && ! $transaksi->duplikat_ditandai)
        <form method="POST" action="{{ route('pemilik.transaksi.duplikat', $transaksi) }}" class="card p-5 sm:p-6">
            @csrf
            <h3 class="section-title">Tandai sebagai duplikat</h3>
            <p class="helper mt-1">Tanda ini membantu audit; transaksi tetap tersimpan sebagai riwayat.</p>
            <div class="mt-4">
                <label for="alasan" class="label">Alasan</label>
                <textarea id="alasan" name="alasan" rows="3" required maxlength="500" class="input" placeholder="Jelaskan alasan penandaan duplikat">{{ old('alasan') }}</textarea>
                @error('alasan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-danger mt-4">Tandai Duplikat</button>
        </form>
    @elseif($transaksi->duplikat_ditandai)
        <div class="flash border-rose-200 bg-rose-50 text-rose-800">
            <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
            <p>Transaksi sudah ditandai duplikat: {{ $transaksi->duplikat_alasan }}</p>
        </div>
    @endif
</div>
@endsection
