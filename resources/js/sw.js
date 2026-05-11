import { precacheAndRoute, cleanupOutdatedCaches } from 'workbox-precaching';
import { registerRoute } from 'workbox-routing';
import { NetworkFirst, StaleWhileRevalidate } from 'workbox-strategies';

cleanupOutdatedCaches();

// Inject the Workbox precache manifest — replaced at build time
precacheAndRoute(self.__WB_MANIFEST ?? []);

// Product search: network-first with a 3-second timeout before falling back to cache
registerRoute(
    ({ url }) => url.pathname.startsWith('/products/search') || url.pathname.startsWith('/bundles/search'),
    new NetworkFirst({ cacheName: 'product-search-v1', networkTimeoutSeconds: 3 })
);

// Catalog pull endpoint: stale-while-revalidate for fast offline reads
registerRoute(
    ({ url }) => url.pathname === '/offline-sync/pull',
    new StaleWhileRevalidate({ cacheName: 'catalog-pull-v1' })
);

// Background Sync: when connectivity is restored, notify open app windows to trigger sync
self.addEventListener('sync', event => {
    if (event.tag === 'pos-pending-sales') {
        event.waitUntil(
            self.clients
                .matchAll({ type: 'window', includeUncontrolled: true })
                .then(clients => {
                    for (const client of clients) {
                        client.postMessage({ type: 'SW_TRIGGER_SYNC' });
                    }
                })
        );
    }
});

self.addEventListener('message', event => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});
