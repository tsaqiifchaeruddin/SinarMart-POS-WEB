@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
<div class="mx-auto max-w-5xl" x-data="payment({{ $transaksi->total }})" x-init="init()">
    <script type="application/json" id="offline-sale-data">@json($offlinePayload)</script>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('kasir.transaksi.create') }}" class="inline-flex items-center gap-1 text-sm font-medium text-emerald-700 hover:underline">
                &larr; Kembali ke keranjang
            </a>
            <p class="mt-1 font-mono text-lg font-bold tracking-tight text-slate-900">{{ $transaksi->nomor }}</p>
        </div>
        <span class="badge bg-slate-100 text-slate-600 ring-slate-200">{{ $transaksi->details->sum('qty') }} item</span>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_420px]">
        <section class="card p-5 sm:p-6">
            <div class="flex items-center gap-2">
                <x-icon name="receipt" class="h-5 w-5 text-emerald-600" />
                <h2 class="section-title">Rincian Belanja</h2>
            </div>

            <div class="mt-4 max-h-80 space-y-2 overflow-y-auto overscroll-contain pr-1">
                @foreach($transaksi->details as $detail)
                    <div class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-slate-800">{{ $detail->nama_barang }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $detail->qty }} × Rp{{ number_format($detail->harga_jual, 0, ',', '.') }}</p>
                        </div>
                        <span class="shrink-0 font-semibold text-slate-900">Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <dl class="mt-5 space-y-2.5 border-t border-dashed border-slate-200 pt-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Subtotal</dt>
                    <dd class="font-medium">Rp{{ number_format($transaksi->subtotal, 0, ',', '.') }}</dd>
                </div>
                @if($transaksi->diskon_otomatis > 0)
                    <div class="flex justify-between text-emerald-700">
                        <dt>Diskon otomatis</dt>
                        <dd>−Rp{{ number_format($transaksi->diskon_otomatis, 0, ',', '.') }}</dd>
                    </div>
                @endif
                @if($transaksi->diskon_manual > 0)
                    <div class="flex justify-between text-amber-700">
                        <dt>Diskon manual</dt>
                        <dd>−Rp{{ number_format($transaksi->diskon_manual, 0, ',', '.') }}</dd>
                    </div>
                @endif
                @if($transaksi->pajak_nominal > 0)
                    <div class="flex justify-between text-slate-600">
                        <dt>Pajak {{ rtrim(rtrim(number_format($transaksi->pajak_persen, 2, ',', ''), '0'), ',') }}%</dt>
                        <dd>Rp{{ number_format($transaksi->pajak_nominal, 0, ',', '.') }}</dd>
                    </div>
                @endif
                <div class="flex items-end justify-between border-t border-slate-200 pt-3">
                    <dt class="text-base font-semibold text-slate-800">Total</dt>
                    <dd class="text-2xl font-bold tracking-tight text-slate-900">Rp{{ number_format($transaksi->total, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </section>

        <form method="POST"
              action="{{ route('kasir.transaksi.bayar', $transaksi) }}"
              class="card p-5 sm:p-6"
              @submit.prevent="prosesBayar($event.target)">
            @csrf

            <h2 class="section-title">Metode Pembayaran</h2>
            <div class="mt-4 grid grid-cols-3 gap-2">
                @foreach(['TUNAI' => 'Tunai', 'QRIS' => 'QRIS', 'TRANSFER' => 'Transfer'] as $value => $label)
                    <label class="cursor-pointer rounded-xl border px-2 py-3 text-center text-sm font-semibold transition"
                           :class="metode === '{{ $value }}' ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                        <input type="radio" name="metode" value="{{ $value }}" class="sr-only" x-model="metode" @change="onMethodChange">
                        {{ $label }}
                    </label>
                @endforeach
            </div>

            <div class="mt-5 space-y-4">
                <template x-if="metode === 'TUNAI'">
                    <div>
                        <label for="uang_diterima" class="label">Uang diterima</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                            <input id="uang_diterima" name="uang_diterima" type="number" min="0" step="100" x-model.number="uang"
                                   class="input input-lg pl-12 text-lg font-semibold" inputmode="numeric" placeholder="0">
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button type="button" @click="uang = total" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">Uang pas</button>
                            <template x-for="nominal in quickCash" :key="nominal">
                                <button type="button" @click="uang = nominal" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200" x-text="rupiah(nominal)"></button>
                            </template>
                        </div>
                        <div class="mt-3 flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm">
                            <span class="text-slate-600">Kembalian</span>
                            <span class="font-bold" :class="kembalian >= 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="rupiah(Math.max(kembalian, 0))"></span>
                        </div>
                    </div>
                </template>

                <template x-if="metode !== 'TUNAI'">
                    <div class="space-y-3">
                        <div>
                            <label for="nominal" class="label">Nominal dibayar</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">Rp</span>
                                <input id="nominal" name="nominal" type="number" min="0" step="100" x-model.number="nominal"
                                       class="input input-lg pl-12 text-lg font-semibold" inputmode="numeric">
                            </div>
                        </div>
                        <div>
                            <label for="referensi" class="label">Nomor referensi <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input id="referensi" name="referensi" type="text" maxlength="100" placeholder="Nomor referensi QRIS / transfer" class="input">
                        </div>
                    </div>
                </template>

                <div x-show="!bisaBayar" x-cloak class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
                    <span x-show="metode === 'TUNAI'">Uang diterima masih kurang dari total.</span>
                    <span x-show="metode !== 'TUNAI'">Nominal harus sama dengan total.</span>
                </div>

                <div x-show="error" x-cloak class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-inset ring-rose-200" x-text="error"></div>

                <button type="submit" :disabled="!bisaBayar || syncing" class="btn-primary w-full py-3 text-base disabled:cursor-not-allowed disabled:opacity-60">
                    <template x-if="!syncing">
                        <span class="inline-flex items-center justify-center gap-2"><x-icon name="check" class="h-5 w-5" /> Proses Pembayaran</span>
                    </template>
                    <template x-if="syncing">
                        <span class="inline-flex items-center justify-center gap-2">
                            <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                            Memproses...
                        </span>
                    </template>
                </button>

                <button type="button"
                        @click="simpanOffline()"
                        :disabled="!bisaBayar || syncing"
                        class="btn w-full border border-slate-300 bg-white py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                    <x-icon name="box" class="h-4 w-4" /> Simpan sebagai transaksi offline
                </button>
                <p class="helper text-center">Jika jaringan terputus saat memproses, transaksi otomatis masuk antrean dan dikirim saat online.</p>
            </div>
        </form>
    </div>

    <div x-show="offlineReceipt" x-cloak class="fixed inset-0 z-[80] overflow-y-auto bg-slate-950/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="offline-title">
        <div class="mx-auto mt-6 w-full max-w-sm rounded-3xl bg-white p-5 shadow-2xl">
            <div class="flex items-start gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <x-icon name="warning" class="h-6 w-6" />
                </div>
                <div>
                    <h2 id="offline-title" class="text-lg font-bold tracking-tight text-slate-900">Transaksi disimpan offline</h2>
                    <p class="mt-1 text-sm text-slate-500">Transaksi ini belum tercatat di server. Antrean akan dikirim otomatis saat koneksi tersedia.</p>
                </div>
            </div>

            <div class="receipt mx-auto mt-4 max-h-[55vh] overflow-y-auto rounded-2xl border border-dashed border-slate-300 bg-white p-4 text-[11px] leading-snug text-black">
                <p class="text-center text-sm font-bold uppercase tracking-wide" x-text="offlineReceipt?.namaToko"></p>
                <template x-for="(baris, index) in (offlineReceipt?.alamat || [])" :key="index">
                    <p class="text-center" x-text="baris"></p>
                </template>

                <div class="my-2 border-t border-dashed border-black"></div>

                <div class="flex justify-between gap-2"><span>No</span><span class="text-right font-mono" x-text="offlineReceipt?.nomor"></span></div>
                <div class="flex justify-between gap-2"><span>Tanggal</span><span class="text-right" x-text="offlineReceipt?.tanggal"></span></div>
                <div class="flex justify-between gap-2"><span>Kasir</span><span class="text-right" x-text="offlineReceipt?.kasir"></span></div>

                <div class="my-2 border-t border-dashed border-black"></div>

                <template x-for="(item, index) in (offlineReceipt?.items || [])" :key="index">
                    <div class="mb-1">
                        <p class="font-medium" x-text="item.nama"></p>
                        <div class="flex justify-between gap-2">
                            <span x-text="item.qty + ' x ' + rupiah(item.harga)"></span>
                            <span x-text="rupiah(item.jumlah)"></span>
                        </div>
                    </div>
                </template>

                <div class="my-2 border-t border-dashed border-black"></div>

                <div class="flex justify-between gap-2"><span>Subtotal</span><span x-text="rupiah(offlineReceipt?.subtotal)"></span></div>
                <div x-show="Number(offlineReceipt?.diskonOtomatis || 0) > 0" class="flex justify-between gap-2">
                    <span>Diskon otomatis</span><span x-text="'-' + rupiah(offlineReceipt?.diskonOtomatis)"></span>
                </div>
                <div x-show="Number(offlineReceipt?.diskonManual || 0) > 0" class="flex justify-between gap-2">
                    <span>Diskon manual</span><span x-text="'-' + rupiah(offlineReceipt?.diskonManual)"></span>
                </div>
                <div x-show="Number(offlineReceipt?.pajakNominal || 0) > 0" class="flex justify-between gap-2">
                    <span x-text="'Pajak ' + Number(offlineReceipt?.pajakPersen || 0) + '%'"></span>
                    <span x-text="rupiah(offlineReceipt?.pajakNominal)"></span>
                </div>

                <div class="my-2 border-t border-dashed border-black"></div>
                <div class="flex justify-between gap-2 text-sm font-bold"><span>TOTAL</span><span x-text="rupiah(offlineReceipt?.total)"></span></div>
                <div class="mt-1 flex justify-between gap-2"><span>Metode</span><span x-text="offlineReceipt?.metode"></span></div>
                <template x-if="offlineReceipt?.metode === 'TUNAI'">
                    <div>
                        <div class="flex justify-between gap-2"><span>Tunai</span><span x-text="rupiah(offlineReceipt?.tunai)"></span></div>
                        <div class="flex justify-between gap-2"><span>Kembali</span><span x-text="rupiah(offlineReceipt?.kembali)"></span></div>
                    </div>
                </template>
                <template x-if="offlineReceipt?.metode !== 'TUNAI'">
                    <div class="flex justify-between gap-2"><span>Nominal</span><span x-text="rupiah(offlineReceipt?.nominal)"></span></div>
                </template>

                <div class="my-2 border-t border-dashed border-black"></div>
                <p class="text-center" x-text="offlineReceipt?.footer"></p>
                <p class="mt-2 text-center font-semibold">STRUK OFFLINE — BELUM DIKIRIM</p>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" @click="printOfflineReceipt()" class="btn-primary">
                    <x-icon name="receipt" class="h-4 w-4" /> Cetak
                </button>
                <button type="button" @click="offlineReceipt = null" class="btn-secondary">Tutup</button>
            </div>
            <a href="{{ route('kasir.dashboard') }}" class="btn-ghost mt-2 w-full justify-center bg-slate-100 py-2.5 text-sm font-semibold text-slate-700">
                Kembali ke dashboard
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function payment(total) {
    return {
        total: Number(total),
        metode: 'TUNAI',
        uang: null,
        nominal: Number(total),
        syncing: false,
        error: '',
        payload: null,
        offlineReceipt: null,

        init() {
            const node = document.getElementById('offline-sale-data');

            if (node) {
                try {
                    this.payload = JSON.parse(node.textContent);
                } catch (error) {
                    this.payload = null;
                }
            }
        },

        get kembalian() {
            return Number(this.uang || 0) - this.total;
        },

        get bisaBayar() {
            return this.metode === 'TUNAI'
                ? Number(this.uang || 0) >= this.total
                : Number(this.nominal || 0) === this.total;
        },

        get quickCash() {
            const nominal = [this.total, 20000, 50000, 100000, 200000];
            return [...new Set(nominal.filter(v => v >= this.total))].sort((a, b) => a - b);
        },

        onMethodChange() {
            if (this.metode !== 'TUNAI') {
                this.nominal = this.total;
            } else {
                this.uang = null;
            }
        },

        async prosesBayar(form) {
            if (!this.bisaBayar || this.syncing) {
                return;
            }

            this.error = '';
            this.syncing = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                let data = {};
                try {
                    data = await response.json();
                } catch (error) {
                    data = {};
                }

                if (response.ok && data.success) {
                    window.location.href = data.struk_url || '{{ route('kasir.transaksi.struk', $transaksi) }}';
                    return;
                }

                if (response.status === 422) {
                    this.error = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data.error || 'Pembayaran belum dapat diproses.');
                    return;
                }

                if (response.status === 419) {
                    this.error = 'Sesi login kedaluwarsa. Muat ulang halaman lalu coba lagi.';
                    return;
                }

                this.error = data.error || data.message || 'Pembayaran gagal diproses. Silakan coba lagi.';
            } catch (networkError) {
                // Fetch hanya gagal ketika server tidak dapat dihubungi.
                // Simpan transaksi ke antrean lokal agar tidak kehilangan penjualan.
                this.simpanOffline();
            } finally {
                this.syncing = false;
            }
        },

        simpanOffline() {
            if (!this.bisaBayar) {
                return;
            }

            if (!window.SinarOfflineQueue) {
                this.error = 'Penyimpanan offline tidak tersedia. Muat ulang halaman lalu coba lagi.';
                return;
            }

            const payload = this.payload || {};
            const transaksiId = payload.transaksi_id;

            if (!transaksiId) {
                this.error = 'Data transaksi tidak lengkap. Muat ulang halaman lalu coba lagi.';
                return;
            }

            const entry = {
                transaksi_id: transaksiId,
                nomor: payload.nomor || 'TRX #' + transaksiId,
                total: this.total,
                metode: this.metode,
                uang_diterima: this.metode === 'TUNAI' ? Number(this.uang || 0) : 0,
                nominal: this.metode !== 'TUNAI' ? Number(this.nominal || 0) : 0,
                referensi: document.getElementById('referensi')?.value || null,
            };

            window.SinarOfflineQueue.add(entry);
            this.error = '';
            this.offlineReceipt = {
                ...payload,
                total: this.total,
                metode: this.metode,
                tunai: entry.uang_diterima,
                nominal: entry.nominal,
                kembali: Math.max(0, Number(this.kembalian || 0)),
                tanggal: new Date().toLocaleString('id-ID', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                }),
            };
        },

        printOfflineReceipt() {
            const data = this.offlineReceipt;

            if (!data) {
                return;
            }

            const escape = (value) => String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');

            const uang = (value) => 'Rp' + Number(value || 0).toLocaleString('id-ID');
            const items = (data.items || []).map((item) => `
                <div class="item">
                    <div class="bold">${escape(item.nama)}</div>
                    <div class="row"><span>${escape(item.qty)} x ${uang(item.harga)}</span><span>${uang(item.jumlah)}</span></div>
                </div>
            `).join('');

            const barisDiskon = [
                Number(data.diskonOtomatis || 0) > 0
                    ? `<div class="row"><span>Diskon otomatis</span><span>-${uang(data.diskonOtomatis)}</span></div>`
                    : '',
                Number(data.diskonManual || 0) > 0
                    ? `<div class="row"><span>Diskon manual</span><span>-${uang(data.diskonManual)}</span></div>`
                    : '',
                Number(data.pajakNominal || 0) > 0
                    ? `<div class="row"><span>Pajak ${escape(data.pajakPersen || 0)}%</span><span>${uang(data.pajakNominal)}</span></div>`
                    : '',
            ].join('');

            const pembayaran = data.metode === 'TUNAI'
                ? `<div class="row"><span>Tunai</span><span>${uang(data.tunai)}</span></div>
                   <div class="row"><span>Kembali</span><span>${uang(data.kembali)}</span></div>`
                : `<div class="row"><span>Nominal</span><span>${uang(data.nominal)}</span></div>`;

            const html = `<!doctype html>
                <html lang="id">
                <head>
                    <meta charset="utf-8">
                    <title>Struk ${escape(data.nomor)}</title>
                    <style>
                        @page { margin: 4mm; }
                        * { box-sizing: border-box; }
                        body { margin: 0; color: #000; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 11px; line-height: 1.35; }
                        .receipt { width: 58mm; margin: 0 auto; padding: 2mm; }
                        .center { text-align: center; }
                        .bold { font-weight: 700; }
                        .title { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
                        .row { display: flex; justify-content: space-between; gap: 8px; }
                        .row span:last-child { text-align: right; }
                        .divider { border-top: 1px dashed #000; margin: 6px 0; }
                        .item { margin-bottom: 3px; }
                        .total { font-size: 13px; font-weight: 700; }
                        .note { margin-top: 6px; text-align: center; font-weight: 700; }
                    </style>
                </head>
                <body>
                    <div class="receipt">
                        <div class="center title">${escape(data.namaToko)}</div>
                        ${(data.alamat || []).map((baris) => `<div class="center">${escape(baris)}</div>`).join('')}
                        <div class="divider"></div>
                        <div class="row"><span>No</span><span>${escape(data.nomor)}</span></div>
                        <div class="row"><span>Tanggal</span><span>${escape(data.tanggal)}</span></div>
                        <div class="row"><span>Kasir</span><span>${escape(data.kasir)}</span></div>
                        <div class="divider"></div>
                        ${items}
                        <div class="divider"></div>
                        <div class="row"><span>Subtotal</span><span>${uang(data.subtotal)}</span></div>
                        ${barisDiskon}
                        <div class="divider"></div>
                        <div class="row total"><span>TOTAL</span><span>${uang(data.total)}</span></div>
                        <div class="row"><span>Metode</span><span>${escape(data.metode)}</span></div>
                        ${pembayaran}
                        <div class="divider"></div>
                        <div class="center">${escape(data.footer)}</div>
                        <div class="note">STRUK OFFLINE — BELUM DIKIRIM</div>
                    </div>
                </body>
                </html>`;

            const receiptWindow = window.open('', '_blank', 'width=420,height=720');

            if (!receiptWindow) {
                this.error = 'Izinkan pop-up untuk mencetak struk offline.';
                return;
            }

            receiptWindow.document.write(html);
            receiptWindow.document.close();
            receiptWindow.focus();
            setTimeout(() => receiptWindow.print(), 250);
        },

        rupiah(value) {
            return 'Rp' + Number(value || 0).toLocaleString('id-ID');
        },
    };
}
</script>
@endpush
