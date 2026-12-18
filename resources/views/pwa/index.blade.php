<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="theme-color" content="#059669">
    <link rel="manifest" href="/manifest.json">
    <title>{{ __('m24.pwa_title') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 pb-20"
    x-data="{
        tab: 'home',
        online: navigator.onLine,
        pendingCount: 0,
        token: localStorage.getItem('mandi_api_token') || '',
        mobile: '',
        password: '',
        receiptPartyId: '',
        receiptAmount: '',
        saleCustomerId: '',
        saleItemId: '',
        saleWeight: '10',
        saleRate: '50',
        challanSupplierId: '',
        challanItemId: '',
        challanWeight: '100',
        lookupPartyId: '',
        lookupResult: null,
        summary: { today_sales: 0, today_bills: 0, today_collections: 0, open_lots: 0 },
        db: null,
        async init() {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            }
            window.addEventListener('online', () => { this.online = true; this.syncQueue(); });
            window.addEventListener('offline', () => { this.online = false; });
            await this.openDb();
            await this.refreshPendingCount();
            if (this.token && this.online) {
                this.loadSummary();
            }
        },
        openDb() {
            return new Promise((resolve) => {
                const req = indexedDB.open('mandiOfflineQueue', 1);
                req.onupgradeneeded = () => {
                    req.result.createObjectStore('queue', { keyPath: 'idempotency_key' });
                };
                req.onsuccess = () => { this.db = req.result; resolve(); };
            });
        },
        async refreshPendingCount() {
            if (!this.db) return;
            const tx = this.db.transaction('queue', 'readonly');
            const req = tx.objectStore('queue').count();
            req.onsuccess = () => { this.pendingCount = req.result; };
        },
        async enqueue(endpoint, payload) {
            const item = {
                idempotency_key: crypto.randomUUID ? crypto.randomUUID() : ('IDEM-' + Date.now() + '-' + Math.random()),
                endpoint,
                payload,
                created_at: new Date().toISOString()
            };
            const tx = this.db.transaction('queue', 'readwrite');
            tx.objectStore('queue').put(item);
            await new Promise((r) => { tx.oncomplete = r; });
            await this.refreshPendingCount();
            if (this.online && this.token) {
                await this.syncQueue();
            }
        },
        async syncQueue() {
            if (!this.db || !this.token || !this.online) return;
            const tx = this.db.transaction('queue', 'readonly');
            const items = await new Promise((r) => {
                const req = tx.objectStore('queue').getAll();
                req.onsuccess = () => r(req.result || []);
            });
            for (const item of items) {
                try {
                    const res = await fetch(item.endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'Authorization': 'Bearer ' + this.token,
                            'X-Idempotency-Key': item.idempotency_key,
                        },
                        body: JSON.stringify(item.payload),
                    });
                    if (res.ok) {
                        const delTx = this.db.transaction('queue', 'readwrite');
                        delTx.objectStore('queue').delete(item.idempotency_key);
                    }
                } catch (e) {}
            }
            await this.refreshPendingCount();
        },
        async loginApi() {
            const res = await fetch('/api/v1/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ mobile: this.mobile, password: this.password, device_name: 'Mandi PWA' })
            });
            const data = await res.json();
            if (res.ok && data.token) {
                this.token = data.token;
                localStorage.setItem('mandi_api_token', data.token);
                this.loadSummary();
            } else {
                alert(data.message || 'Login failed');
            }
        },
        async loadSummary() {
            const res = await fetch('/api/v1/dashboard/summary', {
                headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + this.token }
            });
            if (res.ok) {
                const json = await res.json();
                this.summary = json.data || this.summary;
            }
        },
        async queueReceipt() {
            await this.enqueue('/api/v1/receipts', {
                date: new Date().toISOString().slice(0, 10),
                party_id: Number(this.receiptPartyId),
                amount: Number(this.receiptAmount),
                mode: 'cash'
            });
            this.receiptAmount = '';
        },
        async queueSale() {
            await this.enqueue('/api/v1/sales', {
                date: new Date().toISOString().slice(0, 10),
                customer_id: this.saleCustomerId ? Number(this.saleCustomerId) : null,
                payment_mode: 'cash',
                lines: [{ item_id: Number(this.saleItemId), qty: 1, weight: Number(this.saleWeight), rate: Number(this.saleRate) }]
            });
        },
        async queueChallan() {
            await this.enqueue('/api/v1/challans', {
                date: new Date().toISOString().slice(0, 10),
                lines: [{ supplier_id: Number(this.challanSupplierId), item_id: Number(this.challanItemId), gross_weight: Number(this.challanWeight), qty_units: 1 }]
            });
        },
        async lookupCustomer() {
            if (!this.lookupPartyId || !this.token) return;
            const res = await fetch('/api/v1/customers/' + this.lookupPartyId + '/ledger', {
                headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + this.token }
            });
            if (res.ok) {
                this.lookupResult = (await res.json()).data;
            }
        },
        async unlockBiometric() {
            if (window.PublicKeyCredential) {
                alert('WebAuthn Biometric / Device PIN ready.');
            }
        }
    }"
    x-init="init()"
>
    {{-- Top App Bar --}}
    <header class="bg-emerald-700 text-white p-3 flex items-center justify-between sticky top-0 z-20 shadow">
        <div>
            <div class="font-extrabold text-base">{{ __('m24.pwa_title') }}</div>
            <div class="text-xs opacity-90" x-text="online ? 'Online' : 'Offline Mode'"></div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" x-show="pendingCount > 0" @click="syncQueue()" class="px-2.5 py-1 rounded-full bg-amber-400 text-slate-900 text-xs font-extrabold">
                {{ __('m24.pending_sync') }}: <span x-text="pendingCount"></span>
            </button>
            <button type="button" @click="unlockBiometric()" class="px-2 py-1 rounded bg-emerald-800 text-xs font-bold">PIN/Bio</button>
        </div>
    </header>

    <main class="p-3 max-w-lg mx-auto space-y-4">
        <template x-if="!token">
            <div class="bg-white rounded-2xl p-4 shadow space-y-3">
                <h2 class="font-bold text-lg">API Sign In</h2>
                <input type="text" x-model="mobile" placeholder="Mobile or Email" class="w-full rounded-xl border-slate-300 text-base" />
                <input type="password" x-model="password" placeholder="Password" class="w-full rounded-xl border-slate-300 text-base" />
                <button type="button" @click="loginApi()" class="w-full py-3 rounded-xl bg-emerald-600 text-white font-bold text-base">Sign In</button>
            </div>
        </template>

        <div x-show="tab === 'home'" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-white p-4 rounded-2xl shadow-sm"><div class="text-xs text-slate-500">Today Sales</div><div class="text-lg font-extrabold" x-text="'Rs ' + summary.today_sales"></div></div>
                <div class="bg-white p-4 rounded-2xl shadow-sm"><div class="text-xs text-slate-500">Collections</div><div class="text-lg font-extrabold" x-text="'Rs ' + summary.today_collections"></div></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <button @click="tab = 'collect'" class="py-5 rounded-2xl bg-emerald-600 text-white font-extrabold text-base shadow">{{ __('m24.collection_agent') }}</button>
                <button @click="tab = 'sale'" class="py-5 rounded-2xl bg-blue-600 text-white font-extrabold text-base shadow">{{ __('m24.quick_sale') }}</button>
                <button @click="tab = 'challan'" class="py-5 rounded-2xl bg-amber-600 text-white font-extrabold text-base shadow">{{ __('m24.gate_challan') }}</button>
                <button @click="tab = 'lookup'" class="py-5 rounded-2xl bg-slate-800 text-white font-extrabold text-base shadow">{{ __('m24.customer_lookup') }}</button>
            </div>
        </div>

        <div x-show="tab === 'collect'" class="bg-white p-4 rounded-2xl shadow space-y-3">
            <h2 class="font-bold text-lg">{{ __('m24.collection_agent') }}</h2>
            <input type="number" x-model="receiptPartyId" placeholder="Customer ID" class="w-full rounded-xl border-slate-300 text-base" />
            <input type="number" step="0.01" x-model="receiptAmount" placeholder="Amount (Rs)" class="w-full rounded-xl border-slate-300 text-base" />
            <button @click="queueReceipt()" class="w-full py-3.5 rounded-xl bg-emerald-600 text-white font-extrabold text-base">Save Receipt (Offline-Safe)</button>
        </div>

        <div x-show="tab === 'sale'" class="bg-white p-4 rounded-2xl shadow space-y-3">
            <h2 class="font-bold text-lg">{{ __('m24.quick_sale') }}</h2>
            <input type="number" x-model="saleCustomerId" placeholder="Customer ID (optional)" class="w-full rounded-xl border-slate-300 text-base" />
            <input type="number" x-model="saleItemId" placeholder="Item ID" class="w-full rounded-xl border-slate-300 text-base" />
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.001" x-model="saleWeight" placeholder="Weight kg" class="rounded-xl border-slate-300 text-base" />
                <input type="number" step="0.01" x-model="saleRate" placeholder="Rate" class="rounded-xl border-slate-300 text-base" />
            </div>
            <button @click="queueSale()" class="w-full py-3.5 rounded-xl bg-blue-600 text-white font-extrabold text-base">Save Quick Sale</button>
        </div>

        <div x-show="tab === 'challan'" class="bg-white p-4 rounded-2xl shadow space-y-3">
            <h2 class="font-bold text-lg">{{ __('m24.gate_challan') }}</h2>
            <input type="number" x-model="challanSupplierId" placeholder="Supplier ID" class="w-full rounded-xl border-slate-300 text-base" />
            <input type="number" x-model="challanItemId" placeholder="Item ID" class="w-full rounded-xl border-slate-300 text-base" />
            <input type="number" step="0.001" x-model="challanWeight" placeholder="Gross Weight (kg)" class="w-full rounded-xl border-slate-300 text-base" />
            <input type="file" accept="image/*" capture="environment" class="w-full text-sm" />
            <button @click="queueChallan()" class="w-full py-3.5 rounded-xl bg-amber-600 text-white font-extrabold text-base">Save Gate Challan</button>
        </div>

        <div x-show="tab === 'lookup'" class="bg-white p-4 rounded-2xl shadow space-y-3">
            <h2 class="font-bold text-lg">{{ __('m24.customer_lookup') }}</h2>
            <div class="flex gap-2">
                <input type="number" x-model="lookupPartyId" placeholder="Customer ID" class="flex-1 rounded-xl border-slate-300 text-base" />
                <button @click="lookupCustomer()" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-bold">Check</button>
            </div>
            <template x-if="lookupResult">
                <div class="p-3 rounded-xl bg-slate-50 text-sm space-y-1">
                    <div class="font-bold" x-text="lookupResult.party.name"></div>
                    <div>Outstanding: Rs <span x-text="lookupResult.outstanding"></span></div>
                    <div>Crate Balance: <span x-text="lookupResult.crate_balance"></span></div>
                </div>
            </template>
        </div>
    </main>

    {{-- Bottom Navigation --}}
    <nav class="fixed bottom-0 inset-x-0 bg-white border-t flex justify-around py-2 text-xs font-bold">
        <button @click="tab = 'home'" class="px-2 py-1">Home</button>
        <button @click="tab = 'collect'" class="px-2 py-1">Collect</button>
        <button @click="tab = 'sale'" class="px-2 py-1">Sale</button>
        <button @click="tab = 'challan'" class="px-2 py-1">Challan</button>
        <button @click="tab = 'lookup'" class="px-2 py-1">Lookup</button>
    </nav>
</body>
</html>
