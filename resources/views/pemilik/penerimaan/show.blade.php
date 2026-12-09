@extends('layouts.app')

@section('title', 'Tinjau Penerimaan')

@section('content')
@php
    $totalNilai = $penerimaan->totalNilai();
    $totalDibayar = $penerimaan->totalDibayar();
    $sisa = $penerimaan->sisaPembayaran();
    $utang = $penerimaan->sisaHutang();
@endphp

<div class="page-wrap max-w-4xl" x-data="{ tipe: 'TUNAI' }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('pemilik.penerimaan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali</a>
            <h2 class="mt-2 font-mono text-2xl font-bold tracking-tight text-slate-900">{{ $penerimaan->nomor }}</h2>
            <p class="mt-1 text-sm text-slate-500">Faktur {{ $penerimaan->faktur }} · {{ $penerimaan->tanggal->format('d/m/Y') }} · {{ $penerimaan->pemasok->nama }}</p>
        </div>
        <x-status-badge :status="$penerimaan->status" />
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h3 class="section-title">Ringkasan penerimaan</h3>
            <dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
                <div><dt class="text-slate-500">Total faktur</dt><dd class="mt-0.5 font-bold text-slate-900">Rp{{ number_format($totalNilai, 0, ',', '.') }}</dd></div>
                <div><dt class="text-slate-500">Sudah tercatat</dt><dd class="mt-0.5 font-bold text-emerald-700">Rp{{ number_format($totalDibayar, 0, ',', '.') }}</dd></div>
                <div><dt class="text-slate-500">Sisa tagihan</dt><dd class="mt-0.5 font-bold {{ $sisa > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Rp{{ number_format($sisa, 0, ',', '.') }}</dd></div>
                <div><dt class="text-slate-500">Hutang belum lunas</dt><dd class="mt-0.5 font-bold {{ $utang > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Rp{{ number_format($utang, 0, ',', '.') }}</dd></div>
                <div><dt class="text-slate-500">Diverifikasi</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $penerimaan->disetujui_oleh ?? '-' }}</dd></div>
            </dl>
            @if($penerimaan->catatan)
                <div class="mt-4 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600"><strong>Catatan:</strong> {{ $penerimaan->catatan }}</div>
            @endif
        </section>

        <section class="card p-5 sm:p-6">
            <h3 class="section-title">Tindakan</h3>
            @if($penerimaan->status === \App\Enums\StatusPenerimaan::MENUNGGU)
                <p class="helper mt-1">Periksa rincian barang sebelum menyetujui. Barang baik masuk stok; barang rusak otomatis masuk daftar Retur ke Pemasok.</p>
                <form method="POST" action="{{ route('pemilik.penerimaan.verifikasi', $penerimaan) }}" class="mt-4">
                    @csrf
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn-primary w-full" onclick="return confirm('Setujui penerimaan ini?')">Setujui Penerimaan</button>
                </form>

                <form method="POST" action="{{ route('pemilik.penerimaan.verifikasi', $penerimaan) }}" class="mt-4 border-t border-slate-200 pt-4">
                    @csrf
                    <input type="hidden" name="action" value="reject">
                    <label for="catatan" class="label">Alasan penolakan</label>
                    <textarea id="catatan" name="catatan" rows="3" required maxlength="500" class="input" placeholder="Jelaskan alasan penolakan">{{ old('catatan') }}</textarea>
                    @error('catatan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-danger mt-3 w-full" onclick="return confirm('Tolak penerimaan ini?')">Tolak Penerimaan</button>
                </form>
            @else
                <p class="mt-2 text-sm text-slate-500">Penerimaan sudah diproses {{ $penerimaan->waktu_approve?->format('d/m/Y H:i') }}.</p>
            @endif
        </section>
    </div>

    <section class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="section-title">Rincian barang</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Barang</th><th class="text-center">Faktur</th><th class="text-center">Baik</th><th class="text-center">Rusak</th><th class="text-right">Harga Beli</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody>
                    @foreach($penerimaan->details as $detail)
                        <tr>
                            <td><p class="font-medium text-slate-900">{{ $detail->nama_barang }}</p><p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $detail->kode_barang }}</p></td>
                            <td class="text-center">{{ $detail->qty_faktur }}</td>
                            <td class="text-center font-semibold text-emerald-700">{{ $detail->qty_baik }}</td>
                            <td class="text-center font-semibold {{ $detail->qty_rusak > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $detail->qty_rusak }}</td>
                            <td class="whitespace-nowrap text-right text-slate-600">Rp{{ number_format($detail->harga_beli, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($detail->qty_faktur * $detail->harga_beli, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50"><tr><td colspan="5" class="px-4 py-3 text-right text-sm font-semibold text-slate-600">Total faktur</td><td class="px-4 py-3 text-right text-base font-bold text-slate-900">Rp{{ number_format($totalNilai, 0, ',', '.') }}</td></tr></tfoot>
            </table>
        </div>
    </section>

    @if($penerimaan->returPemasok->isNotEmpty())
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="section-title">Retur ke pemasok</h3>
                    <p class="helper mt-0.5">Barang rusak tidak masuk stok dan menunggu penggantian barang kondisi baik.</p>
                </div>
                <a href="{{ route('gudang.retur-pemasok.index', ['penerimaan_id' => $penerimaan->id]) }}" class="btn-secondary">Lihat daftar</a>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($penerimaan->returPemasok as $retur)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $retur->nama_barang }}</p>
                            <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $retur->nomor }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                            <span>Rusak <strong class="text-rose-700">{{ $retur->qty }}</strong></span>
                            <span>Diganti <strong class="text-emerald-700">{{ $retur->qty_diterima }}</strong></span>
                            <x-status-badge :status="$retur->status" />
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($penerimaan->status === \App\Enums\StatusPenerimaan::DISETUJUI && $sisa > 0)
        <section class="card p-5 sm:p-6">
            <h3 class="section-title">Catat pembayaran ke pemasok</h3>
            <p class="helper mt-1">Sisa tagihan Rp{{ number_format($sisa, 0, ',', '.') }}. Pembayaran tunai langsung lunas; hutang memiliki jatuh tempo.</p>
            <form method="POST" action="{{ route('gudang.penerimaan.pembayaran', $penerimaan) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label class="label">Tipe</label>
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-semibold" :class="tipe === 'TUNAI' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500'"><input type="radio" name="tipe" value="TUNAI" class="sr-only" x-model="tipe"> Tunai</label>
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-semibold" :class="tipe === 'HUTANG' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-500'"><input type="radio" name="tipe" value="HUTANG" class="sr-only" x-model="tipe"> Hutang</label>
                    </div>
                </div>
                <div>
                    <label for="jumlah" class="label">Jumlah bayar</label>
                    <input id="jumlah" name="jumlah" type="number" min="1" max="{{ $sisa }}" required value="{{ old('jumlah', $sisa) }}" class="input">
                    @error('pembayaran')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div x-show="tipe === 'HUTANG'" x-cloak>
                    <label for="jatuh_tempo" class="label">Jatuh tempo</label>
                    <input id="jatuh_tempo" name="jatuh_tempo" type="date" min="{{ now()->addDay()->format('Y-m-d') }}" class="input" :required="tipe === 'HUTANG'">
                </div>
                <div class="flex items-end"><button type="submit" class="btn-primary w-full">Simpan Pembayaran</button></div>
            </form>
        </section>
    @endif

    <section class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="section-title">Riwayat pembayaran</h3></div>
        <div class="divide-y divide-slate-100">
            @forelse($penerimaan->pembayaran->sortByDesc('waktu') as $bayar)
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                    <div><p class="text-sm font-semibold text-slate-800">Rp{{ number_format($bayar->jumlah, 0, ',', '.') }} · {{ $bayar->tipe->value }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $bayar->waktu->format('d/m/Y H:i') }}@if($bayar->jatuh_tempo) · jatuh tempo {{ $bayar->jatuh_tempo->format('d/m/Y') }}@endif</p></div>
                    <div class="flex items-center gap-2">
                        <x-status-badge :status="$bayar->status" />
                        @if($bayar->tipe === \App\Enums\TipePembayaranPemasok::HUTANG && $bayar->status === 'MENUNGGU')
                            <form method="POST" action="{{ route('gudang.penerimaan.pembayaran.lunasi', [$penerimaan, $bayar]) }}" onsubmit="return confirm('Tandai hutang ini sudah lunas?');">
                                @csrf
                                <button type="submit" class="btn-ghost bg-emerald-50 px-2.5 py-1.5 text-xs text-emerald-700">Tandai lunas</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-5 py-10 text-center text-sm text-slate-500">Belum ada pembayaran dicatat.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
