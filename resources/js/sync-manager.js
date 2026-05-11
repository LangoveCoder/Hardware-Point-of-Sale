import db from './offline-db';

let pendingCount = 0;
const listeners = new Set();

function notifyListeners() {
    for (const cb of listeners) cb(pendingCount);
}

async function refreshCount() {
    pendingCount = await db.pendingSales.where('status').equals('pending').count();
    notifyListeners();
}

const SyncManager = {
    async init() {
        await refreshCount();

        navigator.serviceWorker?.addEventListener('message', event => {
            if (event.data?.type === 'SW_TRIGGER_SYNC') {
                this.syncNow();
            }
        });

        window.addEventListener('online', () => this.syncNow());
    },

    onCountChange(callback) {
        listeners.add(callback);
        callback(pendingCount);
        return () => listeners.delete(callback);
    },

    getPendingCount() {
        return pendingCount;
    },

    async queueSale(payload) {
        const id = await db.pendingSales.add({
            reference:   payload.reference,
            payload,
            status:      'pending',
            retry_count: 0,
            created_at:  new Date().toISOString(),
        });

        await refreshCount();
        await this._registerBackgroundSync();
        return id;
    },

    async _registerBackgroundSync() {
        try {
            if ('serviceWorker' in navigator && 'SyncManager' in window) {
                const reg = await navigator.serviceWorker.ready;
                await reg.sync.register('pos-pending-sales');
            }
        } catch {
            // Background Sync not supported — online event fallback handles it
        }
    },

    async syncNow() {
        const pending = await db.pendingSales.where('status').equals('pending').toArray();
        if (!pending.length) return { synced: 0, conflicts: 0, errors: 0 };

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const results = { synced: 0, conflicts: 0, errors: 0 };

        for (const job of pending) {
            try {
                const res = await fetch('/offline-sync/push', {
                    method: 'POST',
                    headers: {
                        'Content-Type':    'application/json',
                        'Accept':          'application/json',
                        'X-CSRF-TOKEN':    csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ sales: [job.payload] }),
                });

                if (res.ok || res.status === 409) {
                    const data   = await res.json();
                    const result = data.results?.[0];

                    if (result?.status === 'conflict') {
                        await db.pendingSales.update(job.id, { status: 'conflict' });
                        results.conflicts++;
                    } else {
                        await db.pendingSales.update(job.id, {
                            status:    'synced',
                            synced_at: new Date().toISOString(),
                        });
                        results.synced++;
                    }
                } else {
                    await db.pendingSales.update(job.id, { retry_count: (job.retry_count ?? 0) + 1 });
                    results.errors++;
                }
            } catch {
                await db.pendingSales.update(job.id, { retry_count: (job.retry_count ?? 0) + 1 });
                results.errors++;
            }
        }

        await refreshCount();
        return results;
    },

    async warmProductCache() {
        try {
            const res = await fetch('/offline-sync/pull', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.ok) {
                const { products } = await res.json();
                if (products?.length) {
                    await db.productCache.bulkPut(products);
                }
            }
        } catch {
            // Silently fail — cached data remains available
        }
    },
};

export default SyncManager;
