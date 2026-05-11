import Dexie from 'dexie';

const db = new Dexie('MeasurePOS');

db.version(1).stores({
    pendingSales: '++id, reference, status, created_at',
    productCache: 'id, sku, updated_at',
});

export default db;
