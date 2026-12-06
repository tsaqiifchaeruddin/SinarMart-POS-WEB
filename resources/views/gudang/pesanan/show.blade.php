@extends('layouts.app')

@section('title', 'Detail Pesanan Pembelian')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('gudang.pesanan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar pesanan</a>
            <h2 class="mt-2 font-mono text-2xl font-bold tracking-tight text-slate-900">{{ $pesanan->nomor }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $pesanan->tanggal->format('d/m/Y') }} · {{ $pesanan->pemasok->nama }}</p>
        </div>
        <x-status-badge :status="$pesanan->status" />
    </div>

    <section class="card p-5 sm:p-6">
        <h3 class="section-title">Informasi pesanan</h3>
        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
            <div><dt class="text-slate-500">Pemasok</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $pesanan->pemasok->nama }}</dd></div>
            <div><dt class="text-slate-500">Kontak</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $pesanan->pemasok->kontak ?: '-' }}</dd></div>
            <div><dt class="text-slate-500">Jumlah item</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $pesanan->details->sum('qty') }}</dd></div>
        </dl>
    </section>

    <section class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="section-title">Rincian pesanan</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Barang</th><th class="text-center">Qty</th><th class="text-right">Harga Beli</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody>
                    @foreach($pesanan->details as $detail)
                        <tr>
                            <td>
                                <p class="font-medium text-slate-900">{{ $detail->nama_barang }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $detail->kode_barang }}</p>
                            </td>
                            <td class="text-center">{{ $detail->qty }}</td>
                            <td class="whitespace-nowrap text-right text-slate-600">Rp{{ number_format($detail->harga_beli, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50">
                    <tr>
                        <td colspan="3" class="px-4 py-3 text-right text-sm font-semibold text-slate-600">Total pesanan</td>
                        <td class="px-4 py-3 text-right text-base font-bold text-slate-900">Rp{{ number_format($pesanan->total, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    @if($pesanan->penerimaan->isNotEmpty())
        <section class="card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4"><h3 class="section-title">Penerimaan terkait</h3></div>
            <div class="divide-y divide-slate-100">
                @foreach($pesanan->penerimaan as $penerimaan)
                    <a href="{{ route('gudang.penerimaan.show', $penerimaan) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-50">
                        <div>
                            <p class="font-mono text-sm font-semibold text-slate-800">{{ $penerimaan->nomor }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Faktur {{ $penerimaan->faktur }} · {{ $penerimaan->tanggal->format('d/m/Y') }}</p>
                        </div>
                        <x-status-badge :status="$penerimaan->status" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="flex flex-wrap justify-end gap-2">
        @if($pesanan->status === \App\Enums\StatusPesanan::DRAFT)
            <form method="POST" action="{{ route('gudang.pesanan.kirim', $pesanan) }}">
                @csrf
                <button type="submit" class="btn-primary">Tandai Sudah Dikirim</button>
            </form>
        @endif

        @if(in_array($pesanan->status, [\App\Enums\StatusPesanan::DRAFT, \App\Enums\StatusPesanan::DIKIRIM], true))
            <a href="{{ route('gudang.penerimaan.create', ['pesanan_id' => $pesanan->id]) }}" class="btn-dark">Catat Penerimaan</a>
        @endif

        @if(in_array($pesanan->status, [\App\Enums\StatusPesanan::DRAFT, \App\Enums\StatusPesanan::DIKIRIM], true) && $pesanan->penerimaan->isEmpty())
            <form method="POST" action="{{ route('gudang.pesanan.batal', $pesanan) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf
                <button type="submit" class="btn-secondary text-rose-600">Batalkan Pesanan</button>
            </form>
        @endif
    </div>
</div>
@endsection
