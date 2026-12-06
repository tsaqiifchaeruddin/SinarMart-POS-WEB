@once
<script>
(function () {
    if (window.SinarOfflineQueue) {
        return;
    }

    const storageKey = 'sinarmart.offline.queue.v1.{{ auth()->id() }}';
    const syncBase = '{{ url('/kasir/transaksi') }}/';
    let syncing = null;

    function read() {
        try {
            const parsed = JSON.parse(localStorage.getItem(storageKey) || '[]');

            return Array.isArray(parsed)
                ? parsed.filter((item) => item && item.transaksi_id && item.metode)
                : [];
        } catch (error) {
            return [];
        }
    }

    function emit(name, detail = {}) {
        window.dispatchEvent(new CustomEvent(name, { detail }));
    }

    function write(items) {
        localStorage.setItem(storageKey, JSON.stringify(items));
        emit('sinar-offline-queue-changed', { items });
    }

    function add(entry) {
        const items = read();
        const id = String(entry.transaksi_id);
        const existing = items.findIndex((item) => String(item.transaksi_id) === id);

        const normalized = {
            ...entry,
            transaksi_id: id,
            queued_at: entry.queued_at || new Date().toISOString(),
            attempts: existing >= 0 ? Number(items[existing].attempts || 0) : 0,
            last_error: null,
        };

        if (existing >= 0) {
            items[existing] = { ...items[existing], ...normalized };
        } else {
            items.push(normalized);
        }

        write(items);

        return normalized;
    }

    function remove(transaksiId) {
        const id = String(transaksiId);
        write(read().filter((item) => String(item.transaksi_id) !== id));
    }

    function update(transaksiId, patch) {
        const id = String(transaksiId);
        write(read().map((item) => (
            String(item.transaksi_id) === id ? { ...item, ...patch } : item
        )));
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    async function syncItem(item) {
        const response = await fetch(syncBase + encodeURIComponent(item.transaksi_id) + '/sync-offline', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                metode: item.metode,
                uang_diterima: Number(item.uang_diterima || 0),
                nominal: Number(item.nominal || 0),
                referensi: item.referensi || null,
            }),
        });

        const data = await response.json().catch(() => ({}));

        return { response, data };
    }

    async function syncAll() {
        if (syncing) {
            return syncing;
        }

        if (!navigator.onLine) {
            const result = {
                synced: 0,
                failed: 0,
                offline: true,
                message: 'Koneksi terputus. Antrean akan dicoba lagi otomatis saat online.',
            };

            emit('sinar-offline-queue-sync', result);

            return result;
        }

        syncing = (async () => {
            let synced = 0;
            let failed = 0;
            let message = '';

            for (const item of read()) {
                if (!navigator.onLine) {
                    message = 'Koneksi terputus. Antrean akan dicoba lagi otomatis.';
                    break;
                }

                try {
                    const { response, data } = await syncItem(item);

                    if (response.ok && data.success) {
                        remove(item.transaksi_id);
                        synced++;
                        continue;
                    }

                    const error = data.error
                        || (data.errors ? Object.values(data.errors).flat()[0] : null)
                        || 'Transaksi belum dapat disinkronkan.';

                    update(item.transaksi_id, {
                        attempts: Number(item.attempts || 0) + 1,
                        last_error: error,
                    });
                    failed++;
                    message = error;

                    if (response.status === 419) {
                        message = 'Sesi login kedaluwarsa. Muat ulang halaman lalu sinkronkan kembali.';
                        break;
                    }
                } catch (error) {
                    update(item.transaksi_id, {
                        attempts: Number(item.attempts || 0) + 1,
                        last_error: 'Tidak dapat terhubung ke server.',
                    });
                    failed++;
                    message = 'Tidak dapat terhubung ke server. Antrean tetap tersimpan.';
                    break;
                }
            }

            emit('sinar-offline-queue-sync', { synced, failed, message });

            return { synced, failed, message };
        })();

        try {
            return await syncing;
        } finally {
            syncing = null;
        }
    }

    window.SinarOfflineQueue = {
        storageKey,
        read,
        add,
        remove,
        update,
        syncAll,
        get isSyncing() {
            return syncing !== null;
        },
    };

    window.addEventListener('online', () => {
        window.SinarOfflineQueue.syncAll();
    });
})();
</script>
@endonce
