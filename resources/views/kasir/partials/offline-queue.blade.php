@php($blocking = $blocking ?? false)

<div x-data="offlineQueuePanel(@js($blocking))"
     x-init="init()"
     x-show="items.length > 0 || message"
     x-cloak
     class="card mb-5 border-amber-200 bg-amber-50/70 p-4 sm:p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                <x-icon name="warning" class="h-5 w-5" />
            </div>
            <div>
                <h3 class="font-semibold text-amber-950">Antrean transaksi offline</h3>
                <p class="mt-0.5 text-sm text-amber-800">
                    <span x-text="items.length"></span> transaksi menunggu dikirim ke server.
                    Jangan tutup shift sebelum antrean kosong.
                </p>
            </div>
        </div>
        <button type="button"
                @click="sync()"
                :disabled="syncing || items.length === 0"
                class="btn bg-amber-600 text-white hover:bg-amber-700 disabled:opacity-60">
            <span x-show="!syncing">Sinkronkan sekarang</span>
            <span x-show="syncing" x-cloak>Menyinkronkan...</span>
        </button>
    </div>

    <p x-show="message" x-cloak x-text="message" class="mt-3 rounded-xl bg-white/70 px-3 py-2 text-sm text-amber-900 ring-1 ring-inset ring-amber-200"></p>

    <div class="mt-4 space-y-2">
        <template x-for="item in items" :key="item.transaksi_id">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-3 ring-1 ring-inset ring-amber-200/70">
                <div class="min-w-0">
                    <p class="font-mono text-sm font-semibold text-slate-900" x-text="item.nomor || ('TRX #' + item.transaksi_id)"></p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        <span x-text="rupiah(item.total)"></span>
                        <span>·</span>
                        <span x-text="item.metode"></span>
                        <span>·</span>
                        <span x-text="waktu(item.queued_at)"></span>
                    </p>
                    <p x-show="item.last_error" x-cloak class="mt-1 text-xs font-medium text-rose-600" x-text="item.last_error"></p>
                </div>
                <div class="flex items-center gap-2">
                    <a :href="'{{ url('/kasir/transaksi') }}/' + item.transaksi_id + '/bayar'"
                       class="btn-ghost bg-slate-100 px-2.5 py-1.5 text-xs text-slate-700">Buka</a>
                    <button type="button"
                            @click="remove(item)"
                            class="btn-ghost bg-rose-50 px-2.5 py-1.5 text-xs text-rose-700">Hapus</button>
                </div>
            </div>
        </template>
    </div>
</div>

@once
@push('scripts')
<script>
function offlineQueuePanel(blocking = false) {
    return {
        items: [],
        syncing: false,
        message: '',
        blocking,

        init() {
            this.refresh();

            window.addEventListener('sinar-offline-queue-changed', () => this.refresh());
            window.addEventListener('sinar-offline-queue-sync', (event) => {
                this.refresh();
                const detail = event.detail || {};

                if (detail.synced > 0 && detail.failed > 0) {
                    this.message = detail.synced + ' transaksi berhasil, '
                        + detail.failed + ' gagal: ' + (detail.message || 'periksa kembali antrean.');
                } else if (detail.synced > 0) {
                    this.message = detail.synced + ' transaksi berhasil disinkronkan.';
                } else if (detail.message) {
                    this.message = detail.message;
                }
            });

            if (this.items.length > 0 && navigator.onLine) {
                setTimeout(() => this.sync(), 400);
            }
        },

        refresh() {
            this.items = window.SinarOfflineQueue.read();
        },

        async sync() {
            this.syncing = true;
            this.message = '';

            try {
                await window.SinarOfflineQueue.syncAll();
            } finally {
                this.syncing = false;
                this.refresh();
            }
        },

        remove(item) {
            if (! confirm('Hapus transaksi ' + (item.nomor || item.transaksi_id) + ' dari antrean? Transaksi ini tidak akan tercatat.')) {
                return;
            }

            window.SinarOfflineQueue.remove(item.transaksi_id);
            this.refresh();
            this.message = 'Transaksi dihapus dari antrean.';
        },

        rupiah(value) {
            return 'Rp' + Number(value || 0).toLocaleString('id-ID');
        },

        waktu(value) {
            if (! value) return '-';
            const date = new Date(value);

            return isNaN(date.getTime())
                ? '-'
                : date.toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
        },
    };
}
</script>
@endpush
@endonce
