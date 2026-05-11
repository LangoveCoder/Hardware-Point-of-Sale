import './bootstrap';

import Alpine from 'alpinejs';
import { registerSW } from 'virtual:pwa-register';
import SyncManager from './sync-manager';
import JsBarcode from 'jsbarcode';
import archiveBoxIcon from 'heroicons/24/outline/archive-box.svg?raw';
import chartBarIcon from 'heroicons/24/outline/chart-bar.svg?raw';
import checkCircleIcon from 'heroicons/24/outline/check-circle.svg?raw';
import clipboardDocumentListIcon from 'heroicons/24/outline/clipboard-document-list.svg?raw';
import cubeIcon from 'heroicons/24/outline/cube.svg?raw';
import exclamationTriangleIcon from 'heroicons/24/outline/exclamation-triangle.svg?raw';
import homeIcon from 'heroicons/24/outline/home.svg?raw';
import magnifyingGlassIcon from 'heroicons/24/outline/magnifying-glass.svg?raw';
import minusIcon from 'heroicons/24/outline/minus.svg?raw';
import moonIcon from 'heroicons/24/outline/moon.svg?raw';
import pencilIcon from 'heroicons/24/outline/pencil.svg?raw';
import plusIcon from 'heroicons/24/outline/plus.svg?raw';
import queueListIcon from 'heroicons/24/outline/queue-list.svg?raw';
import receiptPercentIcon from 'heroicons/24/outline/receipt-percent.svg?raw';
import shoppingCartIcon from 'heroicons/24/outline/shopping-cart.svg?raw';
import signalSlashIcon from 'heroicons/24/outline/signal-slash.svg?raw';
import squares2x2Icon from 'heroicons/24/outline/squares-2x2.svg?raw';
import sunIcon from 'heroicons/24/outline/sun.svg?raw';
import truckIcon from 'heroicons/24/outline/truck.svg?raw';
import usersIcon from 'heroicons/24/outline/users.svg?raw';
import xCircleIcon from 'heroicons/24/outline/x-circle.svg?raw';
import xMarkIcon from 'heroicons/24/outline/x-mark.svg?raw';

const MeasurePOS = {
    icons: {
        archiveBox: archiveBoxIcon,
        chartBar: chartBarIcon,
        checkCircle: checkCircleIcon,
        clipboardDocumentList: clipboardDocumentListIcon,
        cube: cubeIcon,
        exclamationTriangle: exclamationTriangleIcon,
        home: homeIcon,
        magnifyingGlass: magnifyingGlassIcon,
        minus: minusIcon,
        moon: moonIcon,
        pencil: pencilIcon,
        plus: plusIcon,
        queueList: queueListIcon,
        receiptPercent: receiptPercentIcon,
        shoppingCart: shoppingCartIcon,
        signalSlash: signalSlashIcon,
        squares2x2: squares2x2Icon,
        sun: sunIcon,
        truck: truckIcon,
        users: usersIcon,
        xCircle: xCircleIcon,
        xMark: xMarkIcon,
    },
    renderBarcode(element, value, options = {}) {
        if (!element || !value) return;
        JsBarcode(element, value, {
            format: 'CODE128',
            width: 2,
            height: 42,
            margin: 0,
            fontSize: 12,
            displayValue: true,
            ...options,
        });
    },
    formatPKR(amount) {
        return 'PKR ' + Number(amount).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
};

window.MeasurePOS   = MeasurePOS;
window.SyncManager  = SyncManager;
window.Alpine       = Alpine;

// ─── Service Worker + Offline Sync Init ──────────────────────────────────────

const updateSW = registerSW({
    onNeedRefresh() {
        if (confirm('A new version of MeasurePOS is available. Reload now?')) {
            updateSW(true);
        }
    },
    onOfflineReady() {
        SyncManager.warmProductCache();
    },
    onRegistered() {
        navigator.serviceWorker?.addEventListener('message', event => {
            if (event.data?.type === 'SW_TRIGGER_SYNC') {
                SyncManager.syncNow();
            }
        });
    },
});

SyncManager.init();

Alpine.magic('icon', () => (name) => MeasurePOS.icons[name] ?? '');
Alpine.magic('pkr', () => (amount) => MeasurePOS.formatPKR(amount));

Alpine.data('barcodePreview', (initialValue = 'HW-POS-0001') => ({
    value: initialValue,
    render() {
        this.$nextTick(() => MeasurePOS.renderBarcode(this.$refs.barcode, this.value));
    },
    init() {
        this.render();
        this.$watch('value', () => this.render());
    },
}));

// ─── Online Status Component ──────────────────────────────────────────────────
Alpine.data('onlineStatus', () => ({
    isOnline:     navigator.onLine,
    pendingCount: 0,
    syncing:      false,

    init() {
        window.addEventListener('online',  () => { this.isOnline = true; });
        window.addEventListener('offline', () => { this.isOnline = false; });

        SyncManager.onCountChange(count => { this.pendingCount = count; });
    },

    async triggerSync() {
        if (!this.isOnline || this.syncing) return;
        this.syncing = true;
        try {
            await SyncManager.syncNow();
        } finally {
            this.syncing = false;
        }
    },
}));

// ─── Theme Toggle Component ───────────────────────────────────────────────────
Alpine.data('themeToggle', () => ({
    isDark: false,

    init() {
        const stored = localStorage.getItem('theme');
        this.isDark = stored === 'dark' || (!stored && window.matchMedia('(prefers-color-scheme: dark)').matches);

        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!localStorage.getItem('theme')) {
                this.isDark = e.matches;
                document.documentElement.classList.toggle('dark', e.matches);
            }
        });
    },

    toggle() {
        this.isDark = !this.isDark;
        document.documentElement.classList.toggle('dark', this.isDark);
        localStorage.setItem('theme', this.isDark ? 'dark' : 'light');
    },
}));

// ─── POS Cart Component ───────────────────────────────────────────────────────
Alpine.data('posCart', () => ({
    // Search state
    query: '',
    searchResults: [],       // products
    bundleResults: [],       // bundles
    searching: false,
    searchError: null,
    selectedProduct: null,
    selectedBundle: null,

    // Add-to-cart form (product)
    addUnit: '',
    addQty: 1,
    addNotes: '',

    // Bundle qty
    bundleQty: 1,

    // Measurement calculator state
    measureInput: '',
    measureUnit: '',
    calcResult: null,
    calcLoading: false,
    calcError: null,
    overrideReason: '',
    showOverrideReason: false,

    // Cart
    lines: [],

    // Edit modal
    editingIndex: null,
    editQty: 1,
    editNotes: '',

    // Price override modal
    overrideLineIndex: null,
    overrideNewPrice: '',
    overrideNewReason: '',
    overrideError: null,
    userRole: document.querySelector('meta[name="user-role"]')?.content ?? 'cashier',

    // Checkout modal
    checkoutOpen: false,
    amountPaid: '',
    customerName: '',
    paymentType: 'cash',
    selectedCustomer: null,
    customerQuery: '',
    customerResults: [],
    customerSearching: false,
    checkoutLoading: false,
    checkoutError: null,
    completedSale: null,   // set after successful POST
    showReceipt: false,

    // Hold Sale
    heldSales: JSON.parse(localStorage.getItem('pos_held_sales') || '[]'),
    showHeldSales: false,

    // ── Search ──────────────────────────────────────────────────────────────

    async runSearch() {
        const q = this.query.trim();
        if (q.length < 1) { this.searchResults = []; this.bundleResults = []; return; }

        this.searching = true;
        this.searchError = null;

        try {
            // Run product and bundle searches in parallel.
            const [prodRes, bundleRes] = await Promise.all([
                fetch(`/products/search?q=${encodeURIComponent(q)}&limit=15`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                }),
                fetch(`/bundles/search?q=${encodeURIComponent(q)}&limit=5`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                }),
            ]);

            this.searchResults = prodRes.ok ? await prodRes.json() : [];
            this.bundleResults = bundleRes.ok ? await bundleRes.json() : [];
        } catch {
            this.searchError = 'Search failed. Please try again.';
            this.searchResults = [];
            this.bundleResults = [];
        } finally {
            this.searching = false;
        }
    },

    async lookupBarcode(value) {
        if (!value) return;
        try {
            const res = await fetch(`/products/barcode/${encodeURIComponent(value)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) { this.searchError = 'Barcode not found.'; return; }
            const product = await res.json();
            this.selectProduct(product);
        } catch {
            this.searchError = 'Barcode lookup failed.';
        }
    },

    selectProduct(product) {
        this.selectedProduct = product;
        this.selectedBundle  = null;
        this.addUnit = product.sale_unit || product.base_unit;
        this.addQty = 1;
        this.addNotes = '';
        this.measureInput = '';
        this.measureUnit = product.sale_unit || product.base_unit;
        this.calcResult = null;
        this.calcError = null;
        this.overrideReason = '';
        this.showOverrideReason = false;
        this.searchResults = [];
        this.bundleResults = [];
        this.query = '';
        this.$nextTick(() => this.$refs.measureInput?.focus());
    },

    selectBundle(bundle) {
        this.selectedBundle  = bundle;
        this.selectedProduct = null;
        this.bundleQty = 1;
        this.searchResults = [];
        this.bundleResults = [];
        this.query = '';
        this.$nextTick(() => this.$refs.bundleQtyInput?.focus());
    },

    clearSelection() {
        this.selectedProduct = null;
        this.selectedBundle  = null;
        this.addQty = 1;
        this.addUnit = '';
        this.addNotes = '';
        this.bundleQty = 1;
        this.measureInput = '';
        this.measureUnit = '';
        this.calcResult = null;
        this.calcError = null;
        this.overrideReason = '';
        this.showOverrideReason = false;
    },

    // ── Measurement calculator ───────────────────────────────────────────────

    get isMeasuredProduct() {
        if (!this.selectedProduct) return false;
        const t = this.selectedProduct.product_type;
        return t === 'measured' || t === 'convertible';
    },

    get measureUnitIsBase() {
        if (!this.selectedProduct) return true;
        return this.measureUnit === this.selectedProduct.base_unit;
    },

    async runCalculation() {
        if (!this.selectedProduct || !this.measureInput || parseFloat(this.measureInput) <= 0) {
            this.calcResult = null;
            return;
        }

        if (this.measureUnitIsBase) {
            const qty = parseFloat(this.measureInput);
            this.calcResult = {
                calculated_base_qty: qty,
                suggested_qty: qty,
                from_unit: this.measureUnit,
                to_unit: this.selectedProduct.base_unit,
                breakdown: `${qty} ${this.measureUnit} (base unit — no conversion)`,
                is_exact: true,
            };
            this.addQty = qty;
            this.addUnit = this.measureUnit;
            this.checkOverride();
            return;
        }

        this.calcLoading = true;
        this.calcError = null;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
            const res = await fetch(`/products/${this.selectedProduct.id}/calculate`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    from_unit: this.measureUnit,
                    quantity: parseFloat(this.measureInput),
                }),
            });

            if (!res.ok) {
                const err = await res.json();
                this.calcError = err.message ?? 'Calculation failed.';
                this.calcResult = null;
                return;
            }

            this.calcResult = await res.json();
            this.addQty = this.calcResult.suggested_qty;
            this.addUnit = this.calcResult.to_unit;
            this.checkOverride();
        } catch {
            this.calcError = 'Calculation failed. Please try again.';
            this.calcResult = null;
        } finally {
            this.calcLoading = false;
        }
    },

    checkOverride() {
        if (!this.calcResult) { this.showOverrideReason = false; return; }
        const finalQty = parseFloat(this.addQty) || 0;
        this.showOverrideReason = finalQty !== this.calcResult.suggested_qty;
    },

    // ── Cart mutations ───────────────────────────────────────────────────────

    addToCart() {
        if (!this.selectedProduct || parseFloat(this.addQty) <= 0) return;

        const p   = this.selectedProduct;
        const qty = parseFloat(this.addQty) || 0;
        if (qty <= 0) return;

        const unitPrice = parseFloat(p.base_price) || 0;
        const lineTotal = parseFloat((unitPrice * qty).toFixed(2));

        const calculatedQty  = this.calcResult ? this.calcResult.suggested_qty : null;
        const measureDisplay = this.calcResult && this.measureInput
            ? `${this.measureInput} ${this.measureUnit}`
            : null;

        this.lines.push({
            product_id:          p.id,
            bundle_id:           null,
            line_type:           'product',
            description:         p.name,
            sku:                 p.sku,
            unit:                this.addUnit || p.base_unit,
            quantity:            qty,
            calculated_quantity: calculatedQty,
            measure_display:     measureDisplay,
            unit_price:          unitPrice,
            original_unit_price: unitPrice,
            discount_amount:     0,
            line_total:          lineTotal,
            notes:               this.addNotes.trim() || null,
            override_reason:     this.showOverrideReason ? (this.overrideReason.trim() || null) : null,
            stock:               p.stock,
            low_stock:           p.low_stock,
            out_of_stock:        p.out_of_stock,
            is_bundle_header:    false,
            is_component:        false,
        });

        this.clearSelection();
    },

    /**
     * Add a bundle to the cart.
     *
     * Creates:
     *   1. One customer-visible header line (line_type = 'bundle')
     *   2. One hidden component line per bundle item (line_type = 'component')
     *      — these carry the inventory deduction but are NOT shown on the receipt.
     */
    addBundleToCart() {
        const b   = this.selectedBundle;
        const qty = parseFloat(this.bundleQty) || 0;
        if (!b || qty <= 0 || b.out_of_stock) return;

        const bundlePrice    = parseFloat(b.bundle_price) || 0;
        const lineTotal      = parseFloat((bundlePrice * qty).toFixed(2));
        // Unique instance ID so multiple adds of the same bundle don't conflict on remove.
        const instanceId     = `${b.id}-${Date.now()}`;

        // 1. Customer-visible bundle header line.
        this.lines.push({
            product_id:          null,
            bundle_id:           b.id,
            bundle_instance_id:  instanceId,
            line_type:           'bundle',
            description:         b.name,
            sku:                 b.code,
            unit:                'set',
            quantity:            qty,
            calculated_quantity: null,
            measure_display:     null,
            unit_price:          bundlePrice,
            original_unit_price: bundlePrice,
            discount_amount:     0,
            line_total:          lineTotal,
            notes:               null,
            override_reason:     null,
            stock:               { base_qty: b.available_sets, base_unit: 'set' },
            low_stock:           b.available_sets <= 5 && !b.out_of_stock,
            out_of_stock:        b.out_of_stock,
            is_bundle_header:    true,
            is_component:        false,
            // Component summary for display in cart.
            components:          b.components.map(c => `${c.quantity * qty}× ${c.product_name}`).join(', '),
        });

        // 2. Hidden component lines (inventory deduction only — not shown on receipt).
        for (const comp of b.components) {
            this.lines.push({
                product_id:          comp.product_id,
                bundle_id:           b.id,
                bundle_instance_id:  instanceId,
                line_type:           'component',
                description:         comp.product_name,
                sku:                 comp.sku,
                unit:                comp.unit,
                quantity:            comp.quantity * qty,
                calculated_quantity: null,
                measure_display:     null,
                unit_price:          0,
                original_unit_price: 0,
                discount_amount:     0,
                line_total:          0,
                notes:               `Bundle: ${b.name}`,
                override_reason:     null,
                stock:               { base_qty: comp.stock, base_unit: comp.unit },
                low_stock:           false,
                out_of_stock:        !comp.sufficient,
                is_bundle_header:    false,
                is_component:        true,
            });
        }

        this.clearSelection();
    },

    removeLine(index) {
        const line = this.lines[index];

        // If removing a bundle header, also remove its component lines.
        if (line.is_bundle_header && line.bundle_instance_id) {
            const instanceId = line.bundle_instance_id;
            this.lines = this.lines.filter((l, i) =>
                i === index ? false : !(l.is_component && l.bundle_instance_id === instanceId)
            );
            return;
        }

        this.lines.splice(index, 1);
    },

    openEdit(index) {
        this.editingIndex = index;
        this.editQty   = this.lines[index].quantity;
        this.editNotes = this.lines[index].notes || '';
    },

    saveEdit() {
        if (this.editingIndex === null) return;
        const line = this.lines[this.editingIndex];
        const qty  = parseFloat(this.editQty) || 0;
        if (qty <= 0) { this.removeLine(this.editingIndex); this.editingIndex = null; return; }

        // If editing a bundle header, scale component quantities proportionally.
        if (line.is_bundle_header && line.bundle_instance_id) {
            const ratio      = qty / line.quantity;
            const instanceId = line.bundle_instance_id;
            this.lines.forEach(l => {
                if (l.is_component && l.bundle_instance_id === instanceId) {
                    l.quantity   = parseFloat((l.quantity * ratio).toFixed(3));
                    l.line_total = 0;
                }
            });
            line.line_total = parseFloat((line.unit_price * qty).toFixed(2));
        } else {
            line.line_total = parseFloat((line.unit_price * qty).toFixed(2));
        }

        line.quantity = qty;
        line.notes    = this.editNotes.trim() || null;
        this.editingIndex = null;
    },

    cancelEdit() {
        this.editingIndex = null;
    },

    // ── Totals (only non-component lines contribute to the total) ────────────

    get subtotal() {
        return this.lines
            .filter(l => !l.is_component)
            .reduce((s, l) => s + parseFloat(((l.original_unit_price || l.unit_price) * l.quantity).toFixed(2)), 0);
    },

    get discountTotal() {
        return this.lines
            .filter(l => !l.is_component)
            .reduce((s, l) => s + (l.discount_amount || 0), 0);
    },

    get total() {
        return Math.max(this.subtotal - this.discountTotal, 0);
    },

    get itemCount() {
        // Count only customer-visible lines (not hidden component lines).
        return this.lines.filter(l => !l.is_component).length;
    },

    clearCart() {
        this.lines = [];
        this.clearSelection();
        this.completedSale = null;
        this.showReceipt = false;
    },

    holdSale() {
        if (this.lines.length === 0) return;
        const held = {
            id:               Date.now(),
            savedAt:          new Date().toLocaleTimeString(),
            lines:            JSON.parse(JSON.stringify(this.lines)),
            customerName:     this.customerName,
            selectedCustomer: this.selectedCustomer,
            paymentType:      this.paymentType,
            itemCount:        this.lines.filter(l => !l.is_component).length,
            total:            this.total,
        };
        this.heldSales.push(held);
        localStorage.setItem('pos_held_sales', JSON.stringify(this.heldSales));
        this.clearCart();
    },

    resumeHeld(index) {
        const held = this.heldSales[index];
        if (!held) return;
        this.lines            = held.lines;
        this.customerName     = held.customerName || '';
        this.selectedCustomer = held.selectedCustomer || null;
        this.paymentType      = held.paymentType || 'cash';
        this.heldSales.splice(index, 1);
        localStorage.setItem('pos_held_sales', JSON.stringify(this.heldSales));
        this.showHeldSales = false;
    },

    deleteHeld(index) {
        this.heldSales.splice(index, 1);
        localStorage.setItem('pos_held_sales', JSON.stringify(this.heldSales));
    },

    // ── Price override ───────────────────────────────────────────────────────

    get maxDiscountPct() {
        if (this.userRole === 'admin')   return Infinity;
        if (this.userRole === 'manager') return 20;
        return 5; // cashier
    },

    openOverride(index) {
        const line = this.lines[index];
        if (!line || line.is_component) return;
        this.overrideLineIndex = index;
        this.overrideNewPrice  = line.unit_price;
        this.overrideNewReason = '';
        this.overrideError     = null;
    },

    applyOverride() {
        if (this.overrideLineIndex === null) return;
        const line          = this.lines[this.overrideLineIndex];
        const newPrice      = parseFloat(this.overrideNewPrice);
        const originalPrice = line.original_unit_price || line.unit_price;

        if (isNaN(newPrice) || newPrice < 0) {
            this.overrideError = 'Please enter a valid price.';
            return;
        }
        if (newPrice > originalPrice) {
            this.overrideError = 'Override price cannot exceed the original price.';
            return;
        }

        const discountPct = originalPrice > 0
            ? ((originalPrice - newPrice) / originalPrice) * 100
            : 0;

        if (discountPct > this.maxDiscountPct) {
            this.overrideError = `Your role allows a maximum ${this.maxDiscountPct}% discount. This override is ${discountPct.toFixed(1)}%.`;
            return;
        }

        const discountAmount = parseFloat(((originalPrice - newPrice) * line.quantity).toFixed(2));

        // Use splice to replace the element — direct property mutation doesn't
        // trigger Alpine's reactive getter recomputation on nested array items.
        this.lines.splice(this.overrideLineIndex, 1, {
            ...line,
            unit_price:      newPrice,
            discount_amount: discountAmount,
            line_total:      parseFloat((newPrice * line.quantity).toFixed(2)),
            override_reason: this.overrideNewReason.trim() || null,
            has_override:    true,
        });

        this.overrideLineIndex = null;
        this.overrideError     = null;
    },

    cancelOverride() {
        this.overrideLineIndex = null;
        this.overrideError     = null;
    },

    // ── Customer search (for credit checkout) ───────────────────────────────

    async searchCustomers() {
        const q = this.customerQuery.trim();
        if (q.length < 1) { this.customerResults = []; return; }
        this.customerSearching = true;
        try {
            const res = await fetch(`/customers/search?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            this.customerResults = res.ok ? await res.json() : [];
        } catch {
            this.customerResults = [];
        } finally {
            this.customerSearching = false;
        }
    },

    selectCustomer(customer) {
        this.selectedCustomer = customer;
        this.customerQuery    = customer.name;
        this.customerResults  = [];
    },

    // ── Checkout ─────────────────────────────────────────────────────────────

    get changeDue() {
        const paid = parseFloat(this.amountPaid) || 0;
        return Math.max(paid - this.total, 0);
    },

    get amountPaidValid() {
        if (this.paymentType === 'credit') return this.selectedCustomer !== null;
        return (parseFloat(this.amountPaid) || 0) >= this.total;
    },

    async openCheckout() {
        if (this.lines.filter(l => !l.is_component).length === 0) return;

        // Pre-flight stock validation before opening the checkout modal.
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        try {
            const res = await fetch('/sales/validate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    items: this.lines.map(l => ({
                        product_id: l.product_id,
                        bundle_id:  l.bundle_id,
                        line_type:  l.line_type,
                        quantity:   l.quantity,
                    })),
                }),
            });

            if (!res.ok) {
                const err = await res.json();
                // Surface the first stock error on the relevant cart line.
                const firstError = Object.values(err.errors ?? {})[0]?.[0];
                this.checkoutError = firstError ?? 'Stock validation failed. Please review your cart.';
                return;
            }
        } catch {
            // Network error — allow checkout to proceed (offline mode).
        }

        this.amountPaid       = this.total.toFixed(2);
        this.customerName     = '';
        this.paymentType      = 'cash';
        this.selectedCustomer = null;
        this.customerQuery    = '';
        this.customerResults  = [];
        this.checkoutError    = null;
        this.checkoutOpen     = true;
    },

    closeCheckout() {
        this.checkoutOpen = false;
    },

    async submitCheckout() {
        if (!this.amountPaidValid || this.checkoutLoading) return;

        this.checkoutLoading = true;
        this.checkoutError   = null;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

        const buildPayload = (reference) => ({
            reference,
            cashier_id:     null,
            customer_name:  this.paymentType === 'cash' ? (this.customerName.trim() || null) : null,
            customer_id:    this.paymentType === 'credit' ? (this.selectedCustomer?.id ?? null) : null,
            total:          this.total,
            subtotal:       this.subtotal,
            discount_total: this.discountTotal,
            amount_paid:    this.paymentType === 'credit' ? 0 : parseFloat(this.amountPaid),
            change_due:     this.paymentType === 'credit' ? 0 : this.changeDue,
            payment_method: this.paymentType,
            items: this.lines.map(l => ({
                product_id:          l.product_id,
                bundle_id:           l.bundle_id,
                line_type:           l.line_type,
                description:         l.description,
                unit:                l.unit,
                quantity:            l.quantity,
                calculated_quantity: l.calculated_quantity,
                unit_price:          l.unit_price,
                original_unit_price: l.original_unit_price,
                discount_amount:     l.discount_amount || 0,
                line_total:          l.line_total,
                notes:               l.notes,
                override_reason:     l.override_reason,
            })),
        });

        try {
            // 1. Get a server-issued reference and attempt live submission.
            const refRes = await fetch('/sales/reference', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const { reference } = await refRes.json();
            const payload = buildPayload(reference);

            const res = await fetch('/sales', {
                method: 'POST',
                headers: {
                    'Content-Type':     'application/json',
                    'Accept':           'application/json',
                    'X-CSRF-TOKEN':     csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) {
                const err = await res.json();
                this.checkoutError = err.message ?? 'Checkout failed. Please try again.';
                return;
            }

            this.completedSale = await res.json();
            this.checkoutOpen  = false;
            this.showReceipt   = true;

        } catch {
            // Network unavailable — queue locally and sync when back online.
            const ts  = Date.now().toString(36).toUpperCase();
            const rnd = Math.random().toString(36).slice(2, 6).toUpperCase();
            const offlineRef = `INV-OFF-${ts}-${rnd}`;
            const payload    = buildPayload(offlineRef);
            payload.synced   = false;

            try {
                await SyncManager.queueSale(payload);
                this.completedSale = { reference: offlineRef, total: this.total, offline: true };
                this.checkoutOpen  = false;
                this.showReceipt   = true;
            } catch {
                this.checkoutError = 'Unable to complete sale. Please try again.';
            }
        } finally {
            this.checkoutLoading = false;
        }
    },

    newSale() {
        this.clearCart();
    },
}));

Alpine.start();
