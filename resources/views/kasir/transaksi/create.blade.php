@extends('layouts.app')

@section('title', 'Transaksi Baru')

@section('content')
<div class="mx-auto max-w-7xl" x-data="pos()" x-init="init()">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                <x-icon name="cart" class="h-6 w-6" />
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-400">Nomor transaksi</p>
                <p class="font-mono text-lg font-bold tracking-tight text-slate-900">{{ $transaksi->nomor }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="badge bg-emerald-50 text-emerald-700 ring-emerald-200">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> {{ auth()->user()->nama }}
            </span>
            <form method="POST" action="{{ route('kasir.transaksi.batal', $transaksi) }}"
                  onsubmit="return confirm('Batalkan transaksi ini? Semua item akan dihapus.');">
                @csrf
                <button type="submit" class="btn-secondary btn-sm text-rose-600">Batalkan</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <section class="card p-4 sm:p-5">
                <label for="search" class="mb-2 flex items-center justify-between text-sm font-semibold text-slate-800">
                    <span>Cari / Scan Barang</span>
                    <span class="kbd hidden sm:inline">F2</span>
                </label>
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                        <input id="search" type="text" autocomplete="off" autofocus
                               placeholder="Scan barcode atau ketik nama barang..."
                               class="input input-lg pl-11"
                               @input.debounce.250ms="search($event.target.value)"
                               @keydown.enter.prevent="addFirstResult()">
                    </div>
                    <button type="button" @click="search(document.getElementById('search').value)" class="btn-dark shrink-0 px-4">
                        Cari
                    </button>
                </div>

                <div x-show="results.length > 0" x-cloak class="mt-3 max-h-80 divide-y divide-slate-100 overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-white">
                    <template x-for="item in results" :key="item.id">
                        <button type="button" @click="addItem(item.id)"
                                class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-emerald-50/60">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900" x-text="item.nama"></p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    <span x-text="item.kode"></span> · Stok <span x-text="item.stok"></span> <span x-text="item.satuan"></span>
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <span class="text-sm font-bold text-emerald-700" x-text="rupiah(item.harga_jual)"></span>
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-white"><x-icon name="plus" class="h-4 w-4" /></span>
                            </div>
                        </button>
                    </template>
                </div>
                <p x-show="searchMessage" x-cloak class="mt-2 text-sm text-slate-500" x-text="searchMessage"></p>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div>
                        <h2 class="section-title">Keranjang</h2>
                        <p class="helper mt-0.5"><span x-text="cart.length"></span> jenis barang</p>
                    </div>
                    <span class="badge bg-slate-100 text-slate-600 ring-slate-200" x-text="cart.reduce((n, i) => n + Number(i.qty), 0) + ' item'"></span>
                </div>

                <template x-if="cart.length === 0">
                    <div class="px-5 py-14 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <x-icon name="cart" class="h-7 w-7" />
                        </div>
                        <p class="mt-3 font-medium text-slate-700">Keranjang masih kosong</p>
                        <p class="mt-1 text-sm text-slate-500">Scan barcode atau cari nama barang untuk mulai.</p>
                    </div>
                </template>

                <div class="divide-y divide-slate-100">
                    <template x-for="item in cart" :key="item.barang_id">
                        <div class="flex items-center gap-3 px-4 py-3.5 sm:px-5">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900" x-text="item.nama_barang"></p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    <span x-text="rupiah(item.harga_jual)"></span> × <span x-text="item.qty"></span>
                                    <span class="font-semibold text-slate-700">= <span x-text="rupiah(item.subtotal)"></span></span>
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button type="button" @click="changeQty(item, item.qty - 1)" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-lg font-medium text-slate-700 transition active:scale-95 hover:bg-slate-200">−</button>
                                <span class="w-7 text-center text-sm font-bold" x-text="item.qty"></span>
                                <button type="button" @click="changeQty(item, item.qty + 1)" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-lg font-medium text-slate-700 transition active:scale-95 hover:bg-slate-200">+</button>
                                <button type="button" @click="removeItem(item)" class="ml-1 flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus">
                                    <x-icon name="x" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        <aside class="space-y-5">
            <section class="card p-5 xl:sticky xl:top-24">
                <h2 class="section-title">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Subtotal</dt>
                        <dd class="font-semibold text-slate-900" x-text="rupiah(summary.subtotal)"></dd>
                    </div>
                    <div class="flex justify-between gap-3 text-emerald-700" x-show="summary.diskon_otomatis > 0">
                        <dt>Diskon otomatis</dt>
                        <dd x-text="'−' + rupiah(summary.diskon_otomatis)"></dd>
                    </div>
                    <div class="flex justify-between gap-3 text-amber-700" x-show="summary.diskon_manual > 0">
                        <dt>Diskon manual</dt>
                        <dd x-text="'−' + rupiah(summary.diskon_manual)"></dd>
                    </div>
                    <div class="flex justify-between gap-3 text-slate-600" x-show="summary.pajak_nominal > 0">
                        <dt>Pajak</dt>
                        <dd x-text="rupiah(summary.pajak_nominal)"></dd>
                    </div>
                    <div class="flex items-end justify-between gap-3 border-t border-dashed border-slate-200 pt-4">
                        <dt class="text-sm font-semibold text-slate-700">Total</dt>
                        <dd class="text-2xl font-bold tracking-tight text-slate-900" x-text="rupiah(summary.total)"></dd>
                    </div>
                </dl>

                <a :href="'{{ route('kasir.transaksi.bayar.form', $transaksi) }}'"
                   :class="cart.length === 0 ? 'pointer-events-none bg-slate-300 shadow-none' : 'bg-emerald-600 hover:bg-emerald-700'"
                   class="btn mt-5 w-full py-3 text-base text-white">
                    Bayar <span x-text="rupiah(summary.total)"></span>
                </a>
                <p class="helper mt-2 text-center">Tekan Bayar untuk memilih metode pembayaran.</p>
            </section>

            <section class="card p-5" x-data="{ open: false }">
                <button type="button" @click="open = !open" class="flex w-full items-center justify-between gap-2 text-left">
                    <span>
                        <span class="block text-sm font-semibold text-slate-900">Diskon Manual</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Memerlukan persetujuan Pemilik</span>
                    </span>
                    <x-icon name="settings" class="h-5 w-5 text-slate-400 transition" x-bind:class="open ? 'rotate-90' : ''" />
                </button>

                <form x-show="open" x-cloak x-transition class="mt-4 space-y-2.5" @submit.prevent="applyDiscount($event.target)">
                    <input type="number" name="diskon_manual" min="0" required placeholder="Nominal diskon" class="input" inputmode="numeric">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="owner_username" required placeholder="Username Pemilik" class="input" autocomplete="off" autocapitalize="none">
                        <input type="password" name="owner_password" required placeholder="Password" class="input" autocomplete="off">
                    </div>
                    <input type="text" name="alasan" required maxlength="255" placeholder="Alasan diskon" class="input">
                    <button type="submit" class="btn w-full bg-amber-500 text-white hover:bg-amber-600">Terapkan Diskon</button>
                </form>
            </section>
        </aside>
    </div>

    <div x-show="message" x-cloak x-transition
         class="fixed bottom-24 right-4 z-50 max-w-sm rounded-2xl px-4 py-3 text-sm font-medium text-white shadow-xl lg:bottom-6 lg:right-6"
         :class="messageType === 'error' ? 'bg-rose-600' : 'bg-emerald-600'" x-text="message"></div>
</div>
@endsection

@push('scripts')
<script>
function pos() {
    return {
        cart: @json($transaksi->details),
        summary: {
            subtotal: {{ $transaksi->subtotal }},
            diskon_otomatis: {{ $transaksi->diskon_otomatis }},
            diskon_manual: {{ $transaksi->diskon_manual }},
            pajak_nominal: {{ $transaksi->pajak_nominal }},
            total: {{ $transaksi->total }},
        },
        results: [],
        searchMessage: '',
        message: '',
        messageType: 'success',

        init() {
            window.addEventListener('keydown', (e) => {
                if (e.key === 'F2') {
                    e.preventDefault();
                    document.getElementById('search')?.focus();
                }
            });
        },

        rupiah(value) {
            return 'Rp' + Number(value || 0).toLocaleString('id-ID');
        },

        notify(text, type = 'success') {
            this.message = text;
            this.messageType = type;
            clearTimeout(this._timer);
            this._timer = setTimeout(() => this.message = '', 3500);
        },

        async request(url, options = {}) {
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                ...options,
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(data.error || data.message || 'Terjadi kesalahan.');
            }

            return data;
        },

        apply(payload) {
            this.cart = payload.transaksi.details;
            this.summary = {
                subtotal: payload.subtotal,
                diskon_otomatis: payload.diskon_otomatis,
                diskon_manual: payload.diskon_manual,
                pajak_nominal: payload.pajak_nominal,
                total: payload.total,
            };
        },

        async search(query) {
            this.searchMessage = '';

            if (!query || query.trim().length < 1) {
                this.results = [];
                return;
            }

            try {
                const data = await this.request('{{ route('kasir.barang.search') }}?q=' + encodeURIComponent(query));
                this.results = Array.isArray(data) ? data : (data.data || []);
                this.searchMessage = this.results.length ? '' : 'Barang tidak ditemukan.';
            } catch (error) {
                this.notify(error.message, 'error');
            }
        },

        addFirstResult() {
            if (this.results.length > 0) {
                this.addItem(this.results[0].id);
                document.getElementById('search').value = '';
                this.results = [];
            } else {
                this.search(document.getElementById('search').value);
            }
        },

        async addItem(barangId) {
            try {
                const data = await this.request('{{ url('/kasir/transaksi') }}/{{ $transaksi->id }}/add-item', {
                    method: 'POST',
                    body: JSON.stringify({ barang_id: barangId, qty: 1 }),
                });
                this.apply(data);
                this.results = [];
                document.getElementById('search').value = '';
                document.getElementById('search').focus();
            } catch (error) {
                this.notify(error.message, 'error');
            }
        },

        async changeQty(item, qty) {
            if (qty < 0) return;

            try {
                const data = await this.request(
                    '{{ url('/kasir/transaksi') }}/{{ $transaksi->id }}/item/' + item.barang_id,
                    { method: 'PUT', body: JSON.stringify({ qty }) }
                );
                this.apply(data);
            } catch (error) {
                this.notify(error.message, 'error');
            }
        },

        async removeItem(item) {
            try {
                const data = await this.request(
                    '{{ url('/kasir/transaksi') }}/{{ $transaksi->id }}/item/' + item.barang_id,
                    { method: 'DELETE' }
                );
                this.apply(data);
            } catch (error) {
                this.notify(error.message, 'error');
            }
        },

        async applyDiscount(form) {
            const formData = new FormData(form);

            try {
                const data = await this.request('{{ route('kasir.transaksi.discount', $transaksi) }}', {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(formData.entries())),
                });
                this.apply(data);
                form.reset();
                this.notify('Diskon berhasil diterapkan.');
            } catch (error) {
                this.notify(error.message, 'error');
            }
        },
    };
}
</script>
@endpush
