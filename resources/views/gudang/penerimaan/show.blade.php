@extends('layouts.app')

@section('title', 'Detail Penerimaan')

@section('content')
@php
    $totalNilai = $penerimaan->totalNilai();
    $totalDibayar = $penerimaan->totalDibayar();
    $sisa = $penerimaan->sisaPembayaran();
    $utang = $penerimaan->sisaHutang();
@endphp

<div class="mx-auto max-w-5xl space-y-5" x-data="{ tipe: 'TUNAI', showPay: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('gudang.penerimaan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar penerimaan</a>
            <h2 class="mt-2 font-mono text-2xl font-bold tracking-tight text-slate-900">{{ $penerimaan->nomor }}</h2>
            <p class="mt-1 text-sm text-slate-500">Faktur {{ $penerimaan->faktur }} · {{ $penerimaan->tanggal->format('d/m/Y') }}</p>
        </div>
        <x-status-badge :status="$penerimaan->status" />
    </div>

    @if($penerimaan->returPemasok->isNotEmpty())
        @php
            $sisaReturPemasok = $penerimaan->returPemasok->sum(fn ($retur) => $retur->sisa());
        @endphp
        <div class="rounded-2xl {{ $sisaReturPemasok > 0 ? 'bg-amber-50 ring-amber-200' : 'bg-emerald-50 ring-emerald-200' }} px-4 py-3 ring-1">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $sisaReturPemasok > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                        <x-icon name="{{ $sisaReturPemasok > 0 ? 'warning' : 'check' }}" class="h-4 w-4" />
                    </span>
                    <div>
                        <p class="text-sm font-semibold {{ $sisaReturPemasok > 0 ? 'text-amber-900' : 'text-emerald-900' }}">
                            {{ $sisaReturPemasok > 0 ? 'Barang rusak menunggu penggantian pemasok' : 'Retur ke pemasok sudah selesai' }}
                        </p>
                        <p class="mt-0.5 text-xs {{ $sisaReturPemasok > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                            {{ $penerimaan->returPemasok->count() }} jenis barang tercatat. Stok baru bertambah setelah penggantian diterima Admin Gudang.
                        </p>
                    </div>
                </div>
                <a href="{{ route('gudang.retur-pemasok.index', ['penerimaan_id' => $penerimaan->id]) }}" class="btn-secondary shrink-0">
                    Buka Retur Pemasok
                </a>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-5">
        <section class="card p-5 sm:p-6 lg:col-span-3">
            <h3 class="section-title">Informasi penerimaan</h3>
            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">Pemasok</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $penerimaan->pemasok->nama }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Pesanan pembelian</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $penerimaan->pesanan?->nomor ?? 'Tidak terkait PO' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Diverifikasi oleh</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $penerimaan->disetujui_oleh ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Waktu verifikasi</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $penerimaan->waktu_approve?->format('d/m/Y H:i') ?? '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-slate-500">Catatan</dt>
                    <dd class="mt-0.5 text-slate-800">{{ $penerimaan->catatan ?: '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h3 class="section-title">Ringkasan nilai</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Total faktur</dt><dd class="font-semibold text-slate-900">Rp{{ number_format($totalNilai, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Sudah tercatat</dt><dd class="font-semibold text-emerald-700">Rp{{ number_format($totalDibayar, 0, ',', '.') }}</dd></div>
                <div class="flex items-end justify-between gap-3 border-t border-dashed border-slate-200 pt-3"><dt class="font-semibold text-slate-700">Sisa tagihan</dt><dd class="text-xl font-bold {{ $sisa > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Rp{{ number_format($sisa, 0, ',', '.') }}</dd></div>
                @if($utang > 0)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Hutang belum lunas</dt><dd class="font-semibold text-amber-700">Rp{{ number_format($utang, 0, ',', '.') }}</dd></div>
                @endif
            </dl>

            @if($penerimaan->status === \App\Enums\StatusPenerimaan::DISETUJUI && $sisa > 0)
                <button type="button" @click="showPay = !showPay" class="btn-primary mt-4 w-full">Catat Pembayaran Pemasok</button>
            @elseif($penerimaan->status === \App\Enums\StatusPenerimaan::MENUNGGU)
                <p class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-inset ring-amber-200">Pembayaran dapat dicatat setelah Pemilik menyetujui penerimaan.</p>
            @elseif($sisa === 0 && $utang === 0)
                <p class="mt-4 rounded-xl bg-emerald-50 px-3 py-2 text-xs text-emerald-800 ring-1 ring-inset ring-emerald-200">Faktur ini sudah lunas.</p>
            @elseif($sisa === 0 && $utang > 0)
                <p class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-inset ring-amber-200">Tagihan sudah tercatat sebagai hutang. Tandai lunas pada riwayat pembayaran setelah dibayar.</p>
            @endif
        </section>
    </div>

    @if($penerimaan->status === \App\Enums\StatusPenerimaan::DISETUJUI && $sisa > 0)
        <section x-show="showPay" x-cloak x-transition class="card p-5 sm:p-6">
            <h3 class="section-title">Catat pembayaran ke pemasok</h3>
            <p class="helper mt-1">Sisa tagihan saat ini Rp{{ number_format($sisa, 0, ',', '.') }}. Pembayaran tunai langsung lunas; hutang memiliki tanggal jatuh tempo.</p>

            <form method="POST" action="{{ route('gudang.penerimaan.pembayaran', $penerimaan) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label class="label">Tipe pembayaran</label>
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-semibold" :class="tipe === 'TUNAI' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500'">
                            <input type="radio" name="tipe" value="TUNAI" class="sr-only" x-model="tipe"> Tunai
                        </label>
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-semibold" :class="tipe === 'HUTANG' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-500'">
                            <input type="radio" name="tipe" value="HUTANG" class="sr-only" x-model="tipe"> Hutang
                        </label>
                    </div>
                    @error('tipe')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="jumlah" class="label">Jumlah bayar</label>
                    <input id="jumlah" name="jumlah" type="number" min="1" max="{{ $sisa }}" required value="{{ old('jumlah', $sisa) }}" class="input" inputmode="numeric">
                    @error('pembayaran')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    @error('jumlah')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div x-show="tipe === 'HUTANG'" x-cloak x-transition>
                    <label for="jatuh_tempo" class="label">Jatuh tempo</label>
                    <input id="jatuh_tempo" name="jatuh_tempo" type="date" min="{{ now()->addDay()->format('Y-m-d') }}" value="{{ old('jatuh_tempo') }}" class="input" :required="tipe === 'HUTANG'">
                    @error('jatuh_tempo')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary w-full">Simpan Pembayaran</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="section-title">Rincian barang</h3>
                <p class="helper mt-0.5">{{ $penerimaan->details->count() }} jenis barang diterima.</p>
            </div>
            <span class="badge bg-slate-100 text-slate-600 ring-slate-200">{{ number_format($penerimaan->details->sum('qty_faktur')) }} qty faktur</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th class="text-center">Faktur</th>
                        <th class="text-center">Baik</th>
                        <th class="text-center">Rusak</th>
                        <th class="text-right">Harga Beli</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penerimaan->details as $detail)
                        <tr>
                            <td>
                                <p class="font-medium text-slate-900">{{ $detail->nama_barang }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $detail->kode_barang }}</p>
                            </td>
                            <td class="text-center">{{ $detail->qty_faktur }}</td>
                            <td class="text-center font-semibold text-emerald-700">{{ $detail->qty_baik }}</td>
                            <td class="text-center font-semibold {{ $detail->qty_rusak > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $detail->qty_rusak }}</td>
                            <td class="whitespace-nowrap text-right text-slate-600">Rp{{ number_format($detail->harga_beli, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-slate-900">Rp{{ number_format($detail->qty_faktur * $detail->harga_beli, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50">
                    <tr>
                        <td colspan="5" class="px-4 py-3 text-right text-sm font-semibold text-slate-600">Total faktur</td>
                        <td class="px-4 py-3 text-right text-base font-bold text-slate-900">Rp{{ number_format($totalNilai, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="section-title">Riwayat pembayaran</h3>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($penerimaan->pembayaran->sortByDesc('waktu') as $bayar)
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Rp{{ number_format($bayar->jumlah, 0, ',', '.') }} · {{ $bayar->tipe->value }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $bayar->waktu->format('d/m/Y H:i') }}@if($bayar->jatuh_tempo) · jatuh tempo {{ $bayar->jatuh_tempo->format('d/m/Y') }}@endif</p>
                    </div>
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
                <div class="px-5 py-10 text-center text-sm text-slate-500">Belum ada pembayaran dicatat.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
