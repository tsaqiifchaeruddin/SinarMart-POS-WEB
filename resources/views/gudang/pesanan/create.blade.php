@extends('layouts.app')

@section('title', 'Buat Pesanan Pembelian')

@php
    $barangData = $barangs->map(fn ($b) => [
        'id' => $b->id,
        'label' => $b->kode . ' — ' . $b->nama,
        'harga_beli' => $b->harga_beli,
    ])->values();
@endphp

@section('content')
<div class="mx-auto max-w-4xl" x-data="pesananForm(@js($barangData), @js(old('items', [])))">
    <div class="mb-5">
        <a href="{{ route('gudang.pesanan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar pesanan</a>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Buat pesanan pembelian</h2>
        <p class="mt-1 text-sm text-slate-500">Susun kebutuhan stok yang akan dipesan ke pemasok. Pesanan masih dapat diubah selama berstatus draft.</p>
    </div>

    <form method="POST" action="{{ route('gudang.pesanan.store') }}" class="space-y-5">
        @csrf

        <section class="card p-5 sm:p-6">
            <h3 class="section-title">Informasi pesanan</h3>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="pemasok_id" class="label">Pemasok</label>
                    <select name="pemasok_id" id="pemasok_id" required class="input">
                        <option value="">Pilih pemasok</option>
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}" @selected(old('pemasok_id') == $p->id)>{{ $p->nama }} ({{ $p->kode }})</option>
                        @endforeach
                    </select>
                    @error('pemasok_id')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tanggal" class="label">Tanggal pesanan</label>
                    <input type="date" name="tanggal" id="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}" class="input">
                    @error('tanggal')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="section-title">Item pesanan</h3>
                    <p class="helper mt-0.5">Isi qty dan harga beli per barang.</p>
                </div>
                <button type="button" @click="add()" class="btn-secondary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Tambah Item</button>
            </div>

            <div class="mt-4 space-y-3">
                <template x-for="(row, index) in rows" :key="row.key">
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-700">Item #<span x-text="index + 1"></span></span>
                            <button type="button" @click="remove(index)" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                        </div>

                        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                            <div class="col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Barang</label>
                                <select x-model.number="row.barang_id" @change="isiHarga(row)" required :name="'items[' + index + '][barang_id]'" class="input py-2">
                                    <option value="">Pilih barang</option>
                                    <template x-for="barang in barangs" :key="barang.id">
                                        <option :value="barang.id" x-text="barang.label"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Qty</label>
                                <input type="number" min="1" required x-model.number="row.qty" :name="'items[' + index + '][qty]'" class="input py-2">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Harga beli</label>
                                <input type="number" min="0" step="100" required x-model.number="row.harga_beli" :name="'items[' + index + '][harga_beli]'" class="input py-2">
                            </div>
                        </div>

                        <p class="mt-2 text-right text-xs text-slate-500">Subtotal: <span class="font-semibold text-slate-800" x-text="rupiah((row.qty || 0) * (row.harga_beli || 0))"></span></p>
                    </div>
                </template>
            </div>

            <div class="mt-4 flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                <span class="text-sm font-medium text-slate-600">Total pesanan</span>
                <span class="text-xl font-bold text-slate-900" x-text="rupiah(totalNilai)"></span>
            </div>
        </section>

        @if($lowStock->count() > 0)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5">
                <h4 class="text-sm font-semibold text-amber-900">Barang dengan stok menipis</h4>
                <p class="mt-0.5 text-xs text-amber-700">Klik untuk menambahkan 10 unit ke pesanan.</p>
                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($lowStock as $item)
                        <button type="button" @click="tambahStokMenipis({{ $item->id }})" class="rounded-xl border border-amber-200 bg-white p-3 text-left transition hover:border-amber-300 hover:bg-amber-100/50">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $item->nama }}</p>
                            <p class="mt-0.5 text-xs text-amber-700">Stok {{ $item->stok }} / min {{ $item->stok_minimum }}</p>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="flex justify-end gap-2">
            <a href="{{ route('gudang.pesanan.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" :disabled="!semuaValid" class="btn-primary">Buat Pesanan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function pesananForm(barangs, oldItems = []) {
    let key = 0;

    return {
        barangs,
        rows: oldItems.length > 0
            ? oldItems.map(item => ({
                key: key++,
                barang_id: item.barang_id ?? '',
                qty: Number(item.qty ?? 1),
                harga_beli: Number(item.harga_beli ?? 0),
            }))
            : [],

        get semuaValid() {
            return this.rows.length > 0 && this.rows.every(row => row.barang_id && row.qty > 0);
        },

        get totalNilai() {
            return this.rows.reduce((total, row) => total + (Number(row.qty || 0) * Number(row.harga_beli || 0)), 0);
        },

        init() {
            if (this.rows.length === 0) {
                this.add();
            }
        },

        add() {
            this.rows.push({ key: key++, barang_id: '', qty: 1, harga_beli: 0 });
        },

        remove(index) {
            if (this.rows.length <= 1) return;
            this.rows.splice(index, 1);
        },

        isiHarga(row) {
            const barang = this.barangs.find(b => Number(b.id) === Number(row.barang_id));
            if (barang) row.harga_beli = barang.harga_beli;
        },

        tambahStokMenipis(id) {
            const barang = this.barangs.find(b => Number(b.id) === Number(id));
            if (!barang) return;

            const existing = this.rows.find(row => Number(row.barang_id) === Number(id));

            if (existing) {
                existing.qty = Number(existing.qty || 0) + 10;
                if (!existing.harga_beli) existing.harga_beli = barang.harga_beli;
                return;
            }

            const empty = this.rows.find(row => !row.barang_id);

            if (empty) {
                empty.barang_id = Number(id);
                empty.qty = 10;
                empty.harga_beli = barang.harga_beli;
                return;
            }

            this.rows.push({ key: key++, barang_id: Number(id), qty: 10, harga_beli: barang.harga_beli });
        },

        rupiah(value) {
            return 'Rp' + Number(value || 0).toLocaleString('id-ID');
        },
    };
}
</script>
@endpush
