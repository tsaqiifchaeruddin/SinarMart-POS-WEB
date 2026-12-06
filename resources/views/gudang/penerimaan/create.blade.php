@extends('layouts.app')

@section('title', 'Penerimaan Barang Baru')

@php
    $barangData = $barangs->map(fn ($b) => [
        'id' => $b->id,
        'label' => $b->kode . ' — ' . $b->nama,
        'harga_beli' => $b->harga_beli,
    ])->values();

@endphp

@section('content')
<div class="mx-auto max-w-5xl" x-data="penerimaanForm(@js($barangData), @js($pesananData), {{ $selectedPesanan?->id ?? 'null' }}, @js(old('items', [])), @js(old('pemasok_id')), @js(old('pesanan_id')))">
    <div class="mb-5">
        <a href="{{ route('gudang.penerimaan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar penerimaan</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Penerimaan barang baru</h2>
        <p class="mt-1 text-sm text-slate-500">Catat barang masuk dari pemasok. Status awal menunggu verifikasi Pemilik sebelum stok bertambah.</p>
    </div>

    <form method="POST" action="{{ route('gudang.penerimaan.store') }}" class="space-y-5">
        @csrf

        <section class="card p-5 sm:p-6">
            <h3 class="section-title">Informasi faktur</h3>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="pesanan_id" class="label">Pesanan pembelian <span class="font-normal text-slate-400">(opsional)</span></label>
                    <select name="pesanan_id" id="pesanan_id" class="input" x-model.number="pesananId" @change="pilihPesanan">
                        <option value="">Tidak terkait pesanan</option>
                        @foreach($pesanans as $po)
                            <option value="{{ $po->id }}">{{ $po->nomor }} — {{ $po->pemasok->nama }} ({{ $po->tanggal->format('d/m/Y') }})</option>
                        @endforeach
                    </select>
                    <p class="helper mt-1">Pilih PO untuk mengisi pemasok dan item secara otomatis.</p>
                </div>
                <div>
                    <label for="pemasok_id" class="label">Pemasok</label>
                    <select name="pemasok_id" id="pemasok_id" required class="input" x-model.number="pemasokId">
                        <option value="">Pilih pemasok</option>
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kode }})</option>
                        @endforeach
                    </select>
                    @error('pemasok_id')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="faktur" class="label">Nomor faktur</label>
                    <input type="text" name="faktur" id="faktur" required maxlength="100" value="{{ old('faktur') }}" placeholder="Nomor faktur pemasok" class="input">
                    @error('faktur')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tanggal" class="label">Tanggal terima</label>
                    <input type="date" name="tanggal" id="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}" class="input">
                    @error('tanggal')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-4">
                <label for="catatan" class="label">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea name="catatan" id="catatan" rows="2" maxlength="500" class="input" placeholder="Kondisi kiriman, nomor kendaraan, dll.">{{ old('catatan') }}</textarea>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="section-title">Item penerimaan</h3>
                    <p class="helper mt-0.5">Qty baik akan menambah stok. Qty rusak dicatat sebagai kerugian.</p>
                </div>
                <button type="button" @click="add" class="btn-secondary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Tambah Item</button>
            </div>

            <div class="mt-4 space-y-3">
                <template x-for="(row, index) in rows" :key="row.key">
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-700">Item #<span x-text="index + 1"></span></span>
                            <button type="button" @click="remove(index)" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                        </div>

                        <div class="grid grid-cols-2 gap-3 md:grid-cols-6">
                            <div class="col-span-2 md:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Barang</label>
                                <select :name="'items[' + index + '][barang_id]'" x-model.number="row.barang_id" @change="isiHarga(row)" required class="input py-2">
                                    <option value="">Pilih barang</option>
                                    <template x-for="barang in barangs" :key="barang.id">
                                        <option :value="barang.id" x-text="barang.label"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Qty faktur</label>
                                <input type="number" min="1" required :name="'items[' + index + '][qty_faktur]'" x-model.number="row.qty_faktur" class="input py-2">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Qty baik</label>
                                <input type="number" min="0" required :name="'items[' + index + '][qty_baik]'" x-model.number="row.qty_baik" class="input py-2">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Qty rusak</label>
                                <input type="number" min="0" required :name="'items[' + index + '][qty_rusak]'" x-model.number="row.qty_rusak" class="input py-2">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Harga beli</label>
                                <input type="number" min="0" step="100" required :name="'items[' + index + '][harga_beli]'" x-model.number="row.harga_beli" class="input py-2">
                            </div>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <p x-show="!valid(row)" x-cloak class="text-xs text-rose-600">Qty baik + rusak tidak boleh melebihi qty faktur.</p>
                            <p class="ml-auto text-xs text-slate-500">Subtotal: <span class="font-semibold text-slate-800" x-text="rupiah((row.qty_faktur || 0) * (row.harga_beli || 0))"></span></p>
                        </div>
                    </div>
                </template>
            </div>

            <div class="mt-4 flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                <span class="text-sm font-medium text-slate-600">Total nilai faktur</span>
                <span class="text-xl font-bold text-slate-900" x-text="rupiah(totalNilai)"></span>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ route('gudang.penerimaan.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" :disabled="!semuaValid" class="btn-primary">Simpan Penerimaan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function penerimaanForm(barangs, pesananData, selectedPesanan, oldItems = [], oldPemasok = null, oldPesanan = null) {
    let key = 0;

    return {
        barangs,
        pesananData,
        pesananId: oldPesanan || selectedPesanan || '',
        pemasokId: oldPemasok || '',

        get semuaValid() {
            return this.rows.length > 0 && this.rows.every(row => row.barang_id && this.valid(row));
        },

        get totalNilai() {
            return this.rows.reduce((total, row) => total + (Number(row.qty_faktur || 0) * Number(row.harga_beli || 0)), 0);
        },

        rows: oldItems.length > 0
            ? oldItems.map(item => ({
                key: key++,
                barang_id: item.barang_id ?? '',
                qty_faktur: Number(item.qty_faktur ?? 0),
                qty_baik: Number(item.qty_baik ?? 0),
                qty_rusak: Number(item.qty_rusak ?? 0),
                harga_beli: Number(item.harga_beli ?? 0),
            }))
            : [],

        init() {
            if (this.rows.length > 0) {
                return;
            }

            if (this.pesananId) {
                this.pilihPesanan();
            } else {
                this.add();
            }
        },

        pilihPesanan() {
            if (!this.pesananId) {
                this.pemasokId = '';
                this.rows = [];
                this.add();
                return;
            }

            const data = this.pesananData[this.pesananId];

            if (!data) return;

            this.pemasokId = data.pemasok_id;
            this.rows = data.items.map(item => ({ ...item, key: key++ }));

            if (this.rows.length === 0) this.add();
        },

        add() {
            this.rows.push({
                key: key++,
                barang_id: '',
                qty_faktur: 0,
                qty_baik: 0,
                qty_rusak: 0,
                harga_beli: 0,
            });
        },

        remove(index) {
            if (this.rows.length <= 1) return;
            this.rows.splice(index, 1);
        },

        isiHarga(row) {
            const barang = this.barangs.find(b => Number(b.id) === Number(row.barang_id));
            if (barang) row.harga_beli = barang.harga_beli;
        },

        valid(row) {
            const faktur = Number(row.qty_faktur || 0);
            const diterima = Number(row.qty_baik || 0) + Number(row.qty_rusak || 0);

            return faktur > 0 && diterima > 0 && diterima <= faktur;
        },

        rupiah(value) {
            return 'Rp' + Number(value || 0).toLocaleString('id-ID');
        },
    };
}
</script>
@endpush
