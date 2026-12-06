@extends('layouts.app')

@section('title', 'Ajukan Retur')

@php
    $trxData = $transaksis->mapWithKeys(function ($trx) {
        return [$trx->id => [
            'nomor' => $trx->nomor,
            'total' => $trx->total,
            'waktu' => $trx->waktu->format('d/m/Y H:i'),
            'details' => $trx->details->map(fn ($d) => [
                'barang_id' => $d->barang_id,
                'nama_barang' => $d->nama_barang,
                'qty' => $d->qty,
                'harga_jual' => $d->harga_jual,
            ])->values(),
        ]];
    });
@endphp

@section('content')
<div class="page-wrap max-w-4xl"
     x-data="returForm(@js($trxData), @js(old('transaksi_id', '')), @js(old('items', [])))"
     x-init="init()">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Ajukan retur barang</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih transaksi dan barang yang diretur. Retur hanya dapat diajukan maksimal 48 jam setelah pembelian dan menunggu persetujuan Pemilik.</p>
    </div>

    <form method="POST" action="{{ route('kasir.retur.store') }}" class="card overflow-hidden">
        @csrf
        <div class="space-y-5 p-5 sm:p-6">
            <div>
                <label for="transaksi_id" class="label">Transaksi</label>
                <select id="transaksi_id" name="transaksi_id" required x-model="transaksiId" @change="pilihTransaksi" class="input">
                    <option value="">Pilih transaksi</option>
                    @foreach($transaksis as $trx)
                        <option value="{{ $trx->id }}">
                            {{ $trx->nomor }} — {{ $trx->waktu->format('d/m/Y H:i') }} — Rp{{ number_format($trx->total, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
                @error('transaksi_id')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                @if($transaksis->isEmpty())
                    <div class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
                        Tidak ada transaksi lunas dalam 48 jam terakhir.
                    </div>
                @endif
            </div>

            <div x-show="transaksiId" x-cloak>
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-800">Barang yang diretur</p>
                    <span class="text-xs text-slate-500" x-text="lines.filter(l => l.checked).length + ' dipilih'"></span>
                </div>

                <template x-if="lines.length === 0">
                    <p class="rounded-xl bg-slate-50 px-4 py-4 text-sm text-slate-500">Transaksi ini tidak memiliki rincian barang.</p>
                </template>

                <div class="space-y-3">
                    <template x-for="(line, index) in lines" :key="line.barang_id">
                        <div class="rounded-xl border p-4 transition" :class="line.checked ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200'">
                            <label class="flex items-start gap-3">
                                <input type="checkbox" x-model="line.checked" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-900" x-text="line.nama_barang"></span>
                                    <span class="text-xs text-slate-500">
                                        Dibeli <span x-text="line.qty"></span> · Rp<span x-text="Number(line.harga_jual).toLocaleString('id-ID')"></span> / item
                                    </span>
                                </span>
                            </label>

                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3" x-show="line.checked" x-cloak>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Qty retur</label>
                                    <input type="number" min="1" :max="line.qty" required x-model.number="line.qty_retur"
                                           :name="'items[' + index + '][qty]'" :disabled="!line.checked"
                                           class="input py-2">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Kondisi</label>
                                    <select x-model="line.kondisi" :name="'items[' + index + '][kondisi]'" :disabled="!line.checked" class="input py-2">
                                        <option value="BAIK">Baik — bisa dijual</option>
                                        <option value="RUSAK">Rusak — kerugian</option>
                                    </select>
                                </div>
                                <div class="col-span-2 sm:col-span-1">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Estimasi refund</label>
                                    <p class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-emerald-700 ring-1 ring-inset ring-slate-200"
                                       x-text="rupiah((line.qty_retur || 0) * line.harga_jual)"></p>
                                </div>
                            </div>

                            <input type="hidden" :name="'items[' + index + '][barang_id]'" :value="line.barang_id" :disabled="!line.checked">
                        </div>
                    </template>
                </div>
            </div>

            <div>
                <label for="alasan" class="label">Alasan retur</label>
                <textarea id="alasan" name="alasan" rows="3" required maxlength="500"
                          placeholder="Contoh: kemasan bocor, produk kedaluwarsa, salah beli"
                          class="input">{{ old('alasan') }}</textarea>
                @error('alasan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
            <div>
                <p class="text-xs text-slate-500">Estimasi refund</p>
                <p class="text-lg font-bold text-slate-900" x-text="rupiah(totalRefund)"></p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('kasir.dashboard') }}" class="btn-secondary">Batal</a>
                <button type="submit" :disabled="!adaYangDipilih" class="btn-primary">Ajukan Retur</button>
            </div>
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="section-title">Retur terakhir saya</h3>
            <p class="helper mt-0.5">Pantau status pengajuan retur yang pernah dibuat.</p>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($returs as $retur)
                <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                    <div class="min-w-0">
                        <p class="truncate font-mono text-sm font-semibold text-slate-800">{{ $retur->nomor }}</p>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $retur->transaksi?->nomor }} · {{ $retur->waktu->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-sm font-semibold text-slate-900">Rp{{ number_format($retur->total_refund, 0, ',', '.') }}</span>
                        <x-status-badge :status="$retur->status" />
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-slate-500">Belum ada pengajuan retur.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function returForm(transaksi, oldTransaksiId = '', oldItems = []) {
    return {
        transaksiId: oldTransaksiId || '',
        lines: [],
        oldItems: oldItems || [],

        init() {
            if (this.transaksiId) {
                this.pilihTransaksi();
                this.terapkanInputLama();
            }
        },

        terapkanInputLama() {
            if (!Array.isArray(this.oldItems) || this.oldItems.length === 0) {
                return;
            }

            this.oldItems.forEach((item) => {
                const line = this.lines.find((baris) => String(baris.barang_id) === String(item.barang_id));

                if (!line) {
                    return;
                }

                line.checked = true;
                line.qty_retur = Math.max(1, Math.min(Number(item.qty || 1), Number(line.qty || 1)));
                line.kondisi = item.kondisi === 'RUSAK' ? 'RUSAK' : 'BAIK';
            });
        },

        get adaYangDipilih() {
            return this.lines.some(line => line.checked);
        },

        get totalRefund() {
            return this.lines
                .filter(line => line.checked)
                .reduce((total, line) => total + (Number(line.qty_retur || 0) * Number(line.harga_jual || 0)), 0);
        },

        rupiah(value) {
            return 'Rp' + Number(value || 0).toLocaleString('id-ID');
        },

        pilihTransaksi() {
            const data = transaksi[this.transaksiId];

            this.lines = (data?.details || []).map(item => ({
                ...item,
                checked: false,
                qty_retur: 1,
                kondisi: 'BAIK',
            }));
        },
    };
}
</script>
@endpush
