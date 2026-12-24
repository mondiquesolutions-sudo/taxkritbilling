@extends('layouts.app')
@section('title', 'Invoice & Voucher Management - Sales, Purchase, Return, PO, Quotation')

@section('content')
@php
    $docTabs = [
        'sales_invoice'    => ['label' => 'Sales Invoices', 'icon' => 'fa-file-invoice-dollar', 'color' => 'indigo'],
        'proforma_invoice' => ['label' => 'Proforma Invoices', 'icon' => 'fa-file-lines', 'color' => 'purple'],
        'purchase_bill'    => ['label' => 'Purchase Bills', 'icon' => 'fa-cart-flatbed', 'color' => 'sky'],
        'sales_return'     => ['label' => 'Sales Return (Credit Note)', 'icon' => 'fa-rotate-left', 'color' => 'rose'],
        'purchase_return'  => ['label' => 'Purchase Return (Debit Note)', 'icon' => 'fa-rotate-right', 'color' => 'orange'],
        'purchase_order'   => ['label' => 'Purchase Orders (PO)', 'icon' => 'fa-clipboard-list', 'color' => 'amber'],
        'quotation'        => ['label' => 'Quotations / Estimates', 'icon' => 'fa-file-signature', 'color' => 'teal'],
        'payment_received' => ['label' => 'Payment Received & Receipt Vouchers', 'icon' => 'fa-hand-holding-dollar', 'color' => 'emerald'],
    ];
@endphp

@php
    $dayUnit = $units->first(fn($u) => in_array(strtoupper($u->short_name), ['DAY', 'DAYS', 'MAN-DAY'], true));
    $productList = $products->map(fn($p) => [
        'id'           => (string) $p->id,
        'name'         => $p->name,
        'item_type'    => $p->item_type,
        'hsn_sac_code' => $p->hsn_sac_code,
        'sales_price'  => (float) $p->sales_price,
        'unit_id'      => (string) ($p->primary_unit_id ?? ''),
        'gst_rate'     => (float) $p->gst_rate,
    ])->values();
    $unitList = $units->map(fn($u) => [
        'id'         => (string) $u->id,
        'short_name' => $u->short_name,
        'name'       => $u->name,
    ])->values();
    $physicalProducts = $products->where('item_type', '!=', 'service')->values();
    $serviceUnitShorts = ['DAY', 'DAYS', 'MAN-DAY', 'HRS', 'HR', 'MON', 'MONTH', 'PAGE', 'BOOK'];
    $nonServiceUnits = $units->filter(fn($u) => !in_array(strtoupper($u->short_name), $serviceUnitShorts))->values();
    $initCurrency = strtoupper($business->currency_code ?: 'INR');
    $initExRate = (float) (\App\Models\Invoice::SUPPORTED_CURRENCIES[$initCurrency]['default_rate'] ?? 1);
    $initProduct = request('mode') === 'service' ? $products->firstWhere('item_type', 'service') : $physicalProducts->first();
    $initUnitId = request('mode') === 'service'
        ? ($dayUnit?->id ?? ($units->first()?->id ?? ''))
        : ($initProduct?->primary_unit_id ?? ($nonServiceUnits->first()?->id ?? ($units->first()?->id ?? '')));
    $initInrPrice = request('mode') === 'service' ? ($initProduct?->sales_price ?? 800) : ($initProduct?->sales_price ?? 0);
    $initConvertedPrice = ($initCurrency !== 'INR' && $initExRate > 0) ? round($initInrPrice / $initExRate, 2) : round($initInrPrice, 2);

    $productCatalog = $products->mapWithKeys(fn($p) => [
        $p->id => [
            'sales_price' => (float) $p->sales_price,
            'unit_id'     => $p->primary_unit_id,
            'gst_rate'    => (float) $p->gst_rate,
            'item_type'   => $p->item_type,
        ]
    ]);
    $unitShortMap = $units->pluck('short_name', 'id');
@endphp

<div class="space-y-6" x-data="{
    showCreateModal: {{ request('mode') === 'service' ? 'true' : 'false' }},
    serviceMode: {{ request('mode') === 'service' ? 'true' : 'false' }},
    showReceivePaymentModal: false,
    payInvoice: { id: '', party_id: '', doc_number: '', party_name: '', amount: 0 },
    openReceivePaymentModal(inv) {
        this.payInvoice = inv;
        this.showReceivePaymentModal = true;
    },
    productList: {{ \Illuminate\Support\Js::from($productList) }},
    unitList: {{ \Illuminate\Support\Js::from($unitList) }},
    productCatalog: {{ \Illuminate\Support\Js::from($productCatalog) }},
    unitShortMap: {{ \Illuminate\Support\Js::from($unitShortMap) }},
    currencyMeta: {{ \Illuminate\Support\Js::from(\App\Models\Invoice::SUPPORTED_CURRENCIES) }},
    currencyCode: '{{ $initCurrency }}',
    exchangeRate: {{ $initExRate }},
    prevExchangeRate: {{ $initExRate }},
    filteredProducts() {
        return this.productList.filter(p => this.serviceMode ? p.item_type === 'service' : p.item_type !== 'service');
    },
    filteredUnits() {
        if (this.serviceMode) return this.unitList;
        const svcUnits = ['DAY', 'DAYS', 'MAN-DAY', 'HRS', 'HR', 'MON', 'MONTH', 'PAGE', 'BOOK'];
        return this.unitList.filter(u => !svcUnits.includes(String(u.short_name || '').toUpperCase()));
    },
    convertInrPrice(inrPrice) {
        const rate = parseFloat(this.exchangeRate || 1);
        if (this.currencyCode === 'INR' || !rate || rate <= 0) {
            return +Number(inrPrice || 0).toFixed(2);
        }
        return +(Number(inrPrice || 0) / rate).toFixed(2);
    },
    applyCurrencyRates(oldRate) {
        const newRate = (this.currencyCode === 'INR') ? 1 : (parseFloat(this.exchangeRate || 1) || 1);
        const prev = parseFloat(oldRate || 1) || 1;
        this.rows.forEach(row => {
            if (row.product_id && this.productCatalog[row.product_id]) {
                row.unit_price = this.convertInrPrice(this.productCatalog[row.product_id].sales_price);
            } else if (row.unit_price) {
                const approxInr = parseFloat(row.unit_price) * prev;
                row.unit_price = this.convertInrPrice(approxInr);
            }
        });
        this.prevExchangeRate = newRate;
    },
    onCurrencyChange() {
        const oldRate = this.prevExchangeRate || 1;
        const meta = this.currencyMeta[this.currencyCode];
        this.exchangeRate = meta ? meta.default_rate : 1;
        this.applyCurrencyRates(oldRate);
    },
    onExchangeRateChange() {
        const oldRate = this.prevExchangeRate || 1;
        this.applyCurrencyRates(oldRate);
    },
    currSymbol() {
        return (this.currencyMeta[this.currencyCode] && this.currencyMeta[this.currencyCode].symbol) ? this.currencyMeta[this.currencyCode].symbol : (this.currencyCode + ' ');
    },
    dayUnitId: '{{ $dayUnit?->id ?? ($units->first()?->id ?? '') }}',
    shippingCharges: 0,
    rows: [{
        product_id: '{{ $initProduct?->id ?? '' }}',
        name: '{{ request('mode') === 'service' ? 'Manpower / Labour Services' : '' }}',
        hsn_sac_code: '{{ request('mode') === 'service' ? '998519' : '9999' }}',
        item_type: '{{ request('mode') === 'service' ? 'service' : 'product' }}',
        unit_id: '{{ $initUnitId }}',
        quantity: 1,
        unit_price: {{ $initConvertedPrice }},
        discount_percent: 0,
        gst_rate: {{ $initProduct?->gst_rate ?? 18 }},
        is_labour: {{ request('mode') === 'service' ? 'true' : 'false' }},
        description: ''
    }],
    openProductModal() {
        this.serviceMode = false;
        this.showCreateModal = true;
        const firstProd = this.filteredProducts()[0] || null;
        const firstUnit = this.filteredUnits()[0] || null;
        this.rows = [{
            product_id: firstProd ? firstProd.id : '',
            name: '',
            hsn_sac_code: '9999',
            item_type: 'product',
            unit_id: firstProd && firstProd.unit_id ? firstProd.unit_id : (firstUnit ? firstUnit.id : ''),
            quantity: 1,
            unit_price: firstProd ? this.convertInrPrice(firstProd.sales_price) : 0,
            discount_percent: 0,
            gst_rate: firstProd ? firstProd.gst_rate : 18,
            is_labour: false,
            description: ''
        }];
    },
    openServicesModal() {
        this.serviceMode = true;
        this.showCreateModal = true;
        const firstSvc = this.filteredProducts()[0] || null;
        this.rows = [{
            product_id: firstSvc ? firstSvc.id : '',
            name: 'Manpower / Labour Services',
            hsn_sac_code: '998519',
            item_type: 'service',
            unit_id: this.dayUnitId || '{{ $units->first()?->id ?? '' }}',
            quantity: 1,
            unit_price: this.convertInrPrice(firstSvc ? firstSvc.sales_price : 800),
            discount_percent: 0,
            gst_rate: firstSvc ? firstSvc.gst_rate : 18,
            is_labour: true,
            description: ''
        }];
    },
    isPerDayRow(row) {
        const uCode = String(this.unitShortMap[row.unit_id] || '').toUpperCase();
        return row.is_labour || ['DAY', 'DAYS', 'MAN-DAY'].includes(uCode);
    },
    onProductChange(row) {
        if (!row.product_id) {
            row.name = '';
            row.hsn_sac_code = this.serviceMode ? '998519' : '9999';
            row.item_type = this.serviceMode ? 'service' : 'product';
            return;
        }
        const meta = this.productCatalog[row.product_id];
        if (!meta) return;
        row.unit_price = this.convertInrPrice(meta.sales_price);
        row.gst_rate = meta.gst_rate;
        row.item_type = meta.item_type;
        if (meta.unit_id) {
            row.unit_id = String(meta.unit_id);
        }
        const uCode = String(this.unitShortMap[row.unit_id] || '').toUpperCase();
        row.is_labour = (meta.item_type === 'service' && ['DAY', 'DAYS', 'MAN-DAY', ''].includes(uCode));
    },
    qtyLabel(row) {
        const uCode = String(this.unitShortMap[row.unit_id] || '').toUpperCase();
        if (uCode === 'PAGE') return 'No. of Pages';
        if (uCode === 'BOOK') return 'No. of Books';
        if (uCode === 'HRS') return 'No. of Hours';
        if (uCode === 'MON') return 'No. of Months';
        if (this.isPerDayRow(row)) return 'No. of Days';
        return 'Qty';
    },
    rateLabel(row) {
        const sym = this.currSymbol().trim();
        const uCode = String(this.unitShortMap[row.unit_id] || '').toUpperCase();
        if (uCode === 'PAGE') return 'Rate / Page (' + sym + ')';
        if (uCode === 'BOOK') return 'Rate / Book (' + sym + ')';
        if (uCode === 'HRS') return 'Hourly Rate (' + sym + ')';
        if (uCode === 'MON') return 'Monthly Rate (' + sym + ')';
        if (this.isPerDayRow(row)) return 'Daily Rate (' + sym + '/Day)';
        return 'Unit Rate (' + sym + ')';
    },
    toggleLabour(row) {
        row.is_labour = !row.is_labour;
        if (row.is_labour && this.dayUnitId) {
            row.unit_id = this.dayUnitId;
        }
    },
    addProductRow() {
        const firstProd = this.filteredProducts()[0] || null;
        const firstUnit = this.filteredUnits()[0] || null;
        this.rows.push({
            product_id: firstProd ? firstProd.id : '',
            name: '',
            hsn_sac_code: this.serviceMode ? '998519' : '9999',
            item_type: this.serviceMode ? 'service' : 'product',
            unit_id: (firstProd && firstProd.unit_id) ? firstProd.unit_id : (firstUnit ? firstUnit.id : ''),
            quantity: 1,
            unit_price: this.convertInrPrice(firstProd ? firstProd.sales_price : 0),
            discount_percent: 0,
            gst_rate: firstProd ? firstProd.gst_rate : 18,
            is_labour: this.serviceMode,
            description: ''
        });
    },
    addLabourRow() {
        const firstSvc = Object.entries(this.productCatalog).find(([, m]) => m.item_type === 'service');
        const pid = firstSvc ? firstSvc[0] : '';
        const meta = this.productCatalog[pid] || {};
        this.rows.push({
            product_id: pid,
            unit_id: this.dayUnitId || '{{ $units->first()?->id ?? '' }}',
            quantity: 1,
            unit_price: this.convertInrPrice(meta.sales_price || 500),
            discount_percent: 0,
            gst_rate: meta.gst_rate ?? 18,
            is_labour: true,
            description: 'Labour Service'
        });
    },
    rowBase(row) {
        const q = parseFloat(row.quantity || 0);
        const r = parseFloat(row.unit_price || 0);
        const d = parseFloat(row.discount_percent || 0);
        return Math.max(0, q * r * (1 - d / 100));
    },
    rowTotal(row) {
        const base = this.rowBase(row);
        const gst = parseFloat(row.gst_rate || 0);
        return base * (1 + gst / 100);
    },
    grandTotal() {
        const itemsSum = this.rows.reduce((sum, r) => sum + this.rowTotal(r), 0);
        return Math.round(itemsSum + parseFloat(this.shippingCharges || 0));
    }
}">

    <!-- Top Document Type Switcher Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            @foreach($docTabs as $tKey => $tMeta)
                @php
                    $tabParams = (request('mode') === 'service' && in_array($tKey, ['sales_invoice', 'proforma_invoice', 'quotation']))
                        ? ['type' => $tKey, 'mode' => 'service']
                        : ['type' => $tKey];
                @endphp
                <a href="{{ route('invoices.index', $tabParams) }}"
                   class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 border transition
                   {{ $docType === $tKey ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <i class="fa-solid {{ $tMeta['icon'] }}"></i>
                    <span>{{ $tMeta['label'] }}</span>
                </a>
            @endforeach
        </div>

        @if($docType !== 'payment_received')
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('business.invoice-settings') }}" class="px-3.5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-palette text-indigo-600 mr-1"></i> Invoice Settings & 7 Themes
            </a>
            <button @click="openProductModal()" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-plus mr-1.5"></i> Create {{ $docTabs[$docType]['label'] ?? 'Document' }} ({{ $nextNumber }})
            </button>
            @if(request('mode') === 'service')
            <button @click="openServicesModal()" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-helmet-safety mr-1.5"></i> Create Service {{ $docTabs[$docType]['label'] ?? 'Invoice' }} (SAC)
            </button>
            @endif
        </div>
        @endif
    </div>

    {{-- ===== PURCHASE BILL: AI Scan & Auto-Create Purchase Bill Panel ===== --}}
    @if($docType === 'purchase_bill')
    <div class="bg-gradient-to-r from-sky-50 via-indigo-50 to-teal-50 border border-sky-200 rounded-2xl p-5 shadow-sm"
         x-data="{ autoUploading: false, scanProgress: '' }">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-3">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-sky-600 text-white flex items-center justify-center text-xl shadow-sm">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        AI Purchase Bill Scanner & 1-Click Auto-Entry
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-300">AUTOMATIC ENTRY</span>
                    </h3>
                    <p class="text-xs text-slate-600 mt-0.5">Upload vendor bill (PDF / JPG / PNG). TaxKrit will scan vendor GSTIN, auto-fetch billing/shipping addresses via GST API, extract line items, taxes & automatically create the purchase bill.</p>
                </div>
            </div>
        </div>

        <form action="{{ route('invoices.auto-create-from-bill') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3"
              @submit="autoUploading = true; scanProgress = 'Scanning bill with AI, extracting GSTIN & auto-creating purchase bill...'">
            @csrf
            <div class="flex-1 min-w-64">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Select / Drop Vendor Purchase Bill (PDF, JPG, PNG)</label>
                <input type="file" name="bill_file" accept=".pdf,.jpg,.jpeg,.png,.webp" required
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs bg-white file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer">
            </div>
            <button type="submit" :disabled="autoUploading"
                    class="px-5 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-2 disabled:opacity-60">
                <i class="fa-solid" :class="autoUploading ? 'fa-spinner fa-spin' : 'fa-bolt'"></i>
                <span x-text="autoUploading ? 'Processing & Creating Bill...' : 'AI Scan & Auto-Create Purchase Bill'"></span>
            </button>
        </form>

        <div x-show="autoUploading" x-cloak class="mt-3 p-3 bg-sky-100/70 border border-sky-300 rounded-xl text-xs text-sky-900 flex items-center gap-2">
            <i class="fa-solid fa-circle-notch fa-spin text-sky-600 text-sm"></i>
            <span x-text="scanProgress"></span>
        </div>
    </div>
    @endif

    <!-- Branch Filter & Multi-GSTIN Switcher Strip -->
    @if(isset($branches) && $branches->count() > 0)
    <div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-sm flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2">
            <span class="font-bold text-slate-700 flex items-center gap-1.5">
                <i class="fa-solid fa-code-branch text-indigo-600"></i>
                Filter by Branch / GSTIN:
            </span>
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('invoices.index', ['type' => $docType, 'branch_id' => 'all']) }}"
                   class="px-3 py-1 rounded-lg font-bold transition {{ ($activeBranchId === 'all') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    All Branches ({{ $business->invoices()->where('document_type', $docType)->count() }})
                </a>
                <a href="{{ route('invoices.index', ['type' => $docType, 'branch_id' => 'head_office']) }}"
                   class="px-3 py-1 rounded-lg font-bold transition {{ ($activeBranchId === 'head_office') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Head Office ({{ $business->gstin ?: 'Primary' }})
                </a>
                @foreach($branches as $br)
                    <a href="{{ route('invoices.index', ['type' => $docType, 'branch_id' => $br->id]) }}"
                       class="px-3 py-1 rounded-lg font-bold transition {{ ($activeBranchId == $br->id) ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $br->branch_name }} <span class="font-mono opacity-80 font-normal">({{ $br->gstin ?: $br->branch_code }})</span>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="text-slate-500 text-[11px]">
            Showing <strong>{{ $invoices->count() }}</strong> {{ $docTabs[$docType]['label'] ?? 'document' }}(s)
        </div>
    </div>
    @endif

    @if($docType === 'payment_received')
    {{-- ===== PAYMENT RECEIVED & RECEIPT VOUCHERS TAB ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-1 flex items-center gap-2">
                <i class="fa-solid fa-receipt text-emerald-600"></i> Create Receipt Voucher (Payment Received)
            </h3>
            <p class="text-xs text-slate-500 mb-4">Record payment received against any pending invoice. Invoice status automatically updates to <strong>PAID</strong>.</p>
            <form method="POST" action="{{ route('payments.store') }}" class="space-y-3 text-xs"
                  x-data="{
                      selectedInvId: '',
                      selectedPartyId: '{{ $parties->first()?->id ?? '' }}',
                      payAmount: '',
                      syncFromInvoice(sel) {
                          const opt = sel.options[sel.selectedIndex];
                          if (!opt || !opt.value) return;
                          this.selectedPartyId = opt.getAttribute('data-party-id') || this.selectedPartyId;
                          this.payAmount = opt.getAttribute('data-balance') || '';
                      }
                  }">
                @csrf
                <input type="hidden" name="payment_type" value="payment_received">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Pending Invoice (Optional)</label>
                    <select name="invoice_id" x-model="selectedInvId" @change="syncFromInvoice($event.target)" class="w-full border rounded-lg px-3 py-2 bg-white">
                        <option value="">-- On-Account / General Receipt Voucher --</option>
                        @foreach($pendingInvoices ?? [] as $pInv)
                            <option value="{{ $pInv->id }}" data-party-id="{{ $pInv->party_id }}" data-balance="{{ $pInv->balance_due }}">
                                #{{ $pInv->document_number }} — {{ $pInv->party?->name }} (Due: ₹{{ number_format($pInv->balance_due, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Client / Party *</label>
                    <select name="party_id" x-model="selectedPartyId" required class="w-full border rounded-lg px-3 py-2 bg-white">
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Amount Received (₹) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="payAmount" required class="w-full border rounded-lg px-3 py-2 font-mono font-bold" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Receipt Date *</label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Payment Mode *</label>
                    <select name="payment_mode" required class="w-full border rounded-lg px-3 py-2 bg-white">
                        <option value="upi_qr">UPI / QR Code</option>
                        <option value="bank_transfer">Bank Transfer (NEFT / RTGS / IMPS)</option>
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque / DD</option>
                        <option value="razorpay">Razorpay</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Transaction / UTR / Cheque No.</label>
                    <input type="text" name="gateway_transaction_id" class="w-full border rounded-lg px-3 py-2 font-mono" placeholder="Optional reference">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Notes</label>
                    <input type="text" name="reference_notes" class="w-full border rounded-lg px-3 py-2" placeholder="Payment received against invoice">
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow">
                    <i class="fa-solid fa-check-double mr-1"></i> Create Receipt Voucher &amp; Mark Paid
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Receipt Vouchers Register</h3>
                <span class="text-xs text-slate-500">{{ ($receiptVouchers ?? collect())->count() }} voucher(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                        <tr>
                            <th class="px-4 py-3">Receipt No.</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Client / Party</th>
                            <th class="px-4 py-3">Against Invoice</th>
                            <th class="px-4 py-3">Mode</th>
                            <th class="px-4 py-3 text-right">Amount (₹)</th>
                            <th class="px-4 py-3 text-right">Voucher</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($receiptVouchers ?? [] as $rv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-emerald-700">#{{ $rv->payment_number }}</td>
                            <td class="px-4 py-3 font-mono">{{ \Carbon\Carbon::parse($rv->payment_date)->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $rv->party?->name ?? 'Customer' }}</td>
                            <td class="px-4 py-3 font-mono">{{ $rv->invoice ? '#' . $rv->invoice->document_number : 'On-Account' }}</td>
                            <td class="px-4 py-3 uppercase">{{ str_replace('_', ' ', $rv->payment_mode) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">₹{{ number_format((float) $rv->amount, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('payments.receipt', $rv->id) }}" target="_blank" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg font-bold inline-flex items-center gap-1">
                                    <i class="fa-solid fa-print"></i> Receipt
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400">No receipt vouchers created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @else
    <!-- Document Register Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Document No & Date</th>
                        <th class="px-4 py-3">Client / Vendor (GSTIN)</th>
                        <th class="px-4 py-3">Place of Supply</th>
                        <th class="px-4 py-3 text-right">Taxable</th>
                        <th class="px-4 py-3 text-right">CGST + SGST / IGST</th>
                        <th class="px-4 py-3 text-right">Grand Total</th>
                        <th class="px-4 py-3 text-right">Balance Due</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('invoices.show', $inv->id) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                        {{ $inv->document_number }}
                                    </a>
                                    @if($inv->branch)
                                        <span class="inline-flex items-center gap-1 text-[10px] text-indigo-800 bg-indigo-50 px-1.5 py-0.5 rounded font-bold border border-indigo-200" title="{{ $inv->branch->branch_name }} ({{ $inv->branch->gstin }})">
                                            <i class="fa-solid fa-store text-[9px]"></i> {{ $inv->branch->branch_name }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded font-medium border border-slate-200">
                                            Head Office
                                        </span>
                                    @endif
                                </div>
                                @if($inv->bankAccount)
                                    <div class="mt-0.5">
                                        <span class="inline-flex items-center gap-1 text-[10px] text-emerald-800 bg-emerald-50 px-1.5 py-0.5 rounded font-medium border border-emerald-200" title="{{ $inv->bankAccount->account_name }} ({{ $inv->bankAccount->account_number }})">
                                            <i class="fa-solid fa-building-columns text-[9px]"></i> {{ $inv->bankAccount->bank_name }}
                                        </span>
                                    </div>
                                @endif
                                <div class="text-xs text-slate-500">{{ $inv->document_date?->format('d M Y') ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $inv->party?->name }}</div>
                                <div class="text-xs text-slate-500 font-mono">GSTIN: {{ $inv->party?->gstin ?: 'Unregistered' }} ({{ $inv->gst_supply_type }})</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="font-medium">{{ $inv->place_of_supply_state_code }}-{{ $inv->place_of_supply_name }}</span>
                                <div class="text-[11px] {{ $inv->is_inter_state ? 'text-amber-600 font-semibold' : 'text-emerald-600' }}">
                                    {{ $inv->is_inter_state ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono">₹{{ number_format($inv->taxable_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs">
                                @if($inv->is_inter_state)
                                    IGST: ₹{{ number_format($inv->igst_amount, 2) }}
                                @else
                                    C: ₹{{ number_format($inv->cgst_amount, 2) }}<br>S: ₹{{ number_format($inv->sgst_amount, 2) }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                                {{ $inv->currency_symbol }}{{ number_format($inv->grand_total, 2) }}
                                @if(strtoupper($inv->currency_code ?? 'INR') !== 'INR')
                                    <div class="text-[10px] font-semibold text-indigo-600">{{ strtoupper($inv->currency_code) }} &bull; ₹{{ number_format($inv->inr_equivalent_total, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold {{ $inv->balance_due > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $inv->currency_symbol }}{{ number_format($inv->balance_due, 2) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($inv->payment_status === 'paid')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                        PAID
                                    </span>
                                @elseif($inv->payment_status === 'not_applicable')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">
                                        N/A
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                        PENDING{{ $inv->payment_status === 'partial' ? ' (PARTIAL)' : '' }}
                                @if($inv->document_status === 'cancelled')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">CANCELLED</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                        {{ $inv->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($inv->payment_status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ strtoupper($inv->payment_status === 'unpaid' ? 'pending' : $inv->payment_status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                @if($inv->document_status !== 'cancelled' && $inv->payment_status !== 'paid' && $inv->payment_status !== 'not_applicable' && (float) $inv->balance_due > 0)
                                <button type="button"
                                        @click="openReceivePaymentModal({
                                            id: {{ $inv->id }},
                                            party_id: {{ $inv->party_id }},
                                            doc_number: '{{ $inv->document_number }}',
                                            party_name: '{{ addslashes($inv->party?->name ?? 'Customer') }}',
                                            amount: {{ (float) $inv->balance_due }}
                                        })"
                                        class="px-2.5 py-1 bg-emerald-600 text-white rounded-lg text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1 shadow-sm"
                                        title="Mark Payment Received & Create Receipt Voucher">
                                    <i class="fa-solid fa-hand-holding-dollar"></i> <span>Payment Received</span>
                                </button>
                                @endif
                                <a href="{{ route('invoices.pdf', $inv->id) }}?preview=1" target="_blank" class="px-2.5 py-1 bg-purple-50 text-purple-700 rounded-lg text-xs font-semibold hover:bg-purple-100 inline-flex items-center gap-1" title="Interactive PDF Overview">
                                    <i class="fa-solid fa-eye"></i> <span>Overview</span>
                                </a>
                                @if(in_array($inv->document_type, ['sales_invoice', 'proforma_invoice', 'quotation']))
                                <a href="{{ route('invoices.show', $inv->id) }}#send-panel" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold hover:bg-emerald-100 inline-flex items-center gap-1" title="Send to Customer">
                                    <i class="fa-brands fa-whatsapp"></i> <span>Send</span>
                                </a>
                                @endif
                                <a href="{{ route('invoices.edit', $inv->id) }}" class="px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg text-xs font-semibold hover:bg-amber-100 inline-flex items-center gap-1" title="Edit Document">
                                    <i class="fa-solid fa-pen-to-square"></i> <span>Edit</span>
                                </a>
                                @if($inv->document_status !== 'cancelled')
                                <form action="{{ route('invoices.cancel', $inv->id) }}" method="POST" class="inline" onsubmit="return confirm('Cancel {{ $inv->document_type_label }} #{{ $inv->document_number }}?')">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 bg-orange-50 text-orange-700 rounded-lg text-xs font-semibold hover:bg-orange-100 inline-flex items-center gap-1" title="Cancel Document">
                                        <i class="fa-solid fa-ban"></i> <span>Cancel</span>
                                    </button>
                                </form>
                                @endif
                                <form action="{{ route('invoices.destroy', $inv->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete {{ $inv->document_type_label }} #{{ $inv->document_number }}?\n\nWarning: Inventory stock and ledger entries will be completely reversed.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-lg text-xs font-semibold hover:bg-rose-100 inline-flex items-center gap-1" title="Delete Document">
                                        <i class="fa-solid fa-trash-can"></i> <span>Delete</span>
                                    </button>
                                </form>
                                @if($inv->document_type === 'proforma_invoice' && $inv->document_status !== 'converted')
                                    <form action="{{ route('invoices.convert', $inv->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="target_type" value="sales_invoice">
                                        <button class="px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-semibold hover:bg-indigo-100 inline-flex items-center gap-1 shadow-sm" title="1-Click Convert Proforma to Sales Invoice">
                                            <i class="fa-solid fa-bolt text-amber-500"></i> <span>Convert to Sales</span>
                                        </button>
                                    </form>
                                @elseif($inv->document_type === 'quotation' && $inv->document_status !== 'converted')
                                    <div class="relative inline-block text-left" x-data="{ open: false }">
                                        <button @click="open = !open" type="button" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold hover:bg-emerald-100 inline-flex items-center gap-1" title="Choose Conversion Target">
                                            <i class="fa-solid fa-share-from-square"></i> <span>Convert</span> <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                        </button>
                                        <div x-show="open" @click.away="open = false" class="absolute right-0 mt-1 w-48 bg-white rounded-xl shadow-xl border border-slate-200 py-1 z-30 text-left text-xs" style="display: none;">
                                            <form action="{{ route('invoices.convert', $inv->id) }}" method="POST" class="block">
                                                @csrf
                                                <input type="hidden" name="target_type" value="proforma_invoice">
                                                <button type="submit" class="w-full text-left px-3 py-2 text-slate-700 hover:bg-purple-50 hover:text-purple-700 font-semibold flex items-center gap-2">
                                                    <i class="fa-solid fa-file-lines text-purple-600"></i> To Proforma Invoice
                                                </button>
                                            </form>
                                            <form action="{{ route('invoices.convert', $inv->id) }}" method="POST" class="block">
                                                @csrf
                                                <input type="hidden" name="target_type" value="sales_invoice">
                                                <button type="submit" class="w-full text-left px-3 py-2 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 font-semibold flex items-center gap-2 border-t border-slate-100">
                                                    <i class="fa-solid fa-file-invoice-dollar text-indigo-600"></i> To Sales Invoice
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @elseif($inv->document_type === 'purchase_order' && $inv->document_status !== 'converted')
                                    <form action="{{ route('invoices.convert', $inv->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button class="px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold hover:bg-emerald-100 inline-flex items-center gap-1" title="Convert to Purchase Bill">
                                            <i class="fa-solid fa-share-from-square"></i> <span>Convert</span>
                                        </button>
                                    </form>
                                @elseif($inv->document_status === 'converted')
                                    <span class="px-2 py-1 bg-slate-100 text-slate-600 rounded-lg text-[11px] font-semibold inline-flex items-center gap-1" title="Already Converted">
                                        <i class="fa-solid fa-check-double text-emerald-600"></i> Converted
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-8 text-center text-slate-400">No documents found for this voucher type.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Create Multi-Item GST Document -->
    <div x-show="showCreateModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-5xl w-full p-6 shadow-xl max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold">New {{ $docTabs[$docType]['label'] ?? 'Document' }} ({{ $nextNumber }})</h3>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('invoices.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <input type="hidden" name="document_type" value="{{ $docType }}">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Select Client / Vendor *</label>
                        <select name="party_id" id="createPartySelect" onchange="syncBuyerGstState(this)" required class="w-full border rounded-lg px-3 py-2">
                            @forelse($parties as $p)
                                @php
                                    $partyState = $p->billing_state_code ?: (preg_match('/^(\d{2})/', (string) $p->gstin, $m) ? $m[1] : '');
                                    $partyState = $partyState !== '' ? str_pad((string) $partyState, 2, '0', STR_PAD_LEFT) : '';
                                    $partyBilling = trim((string) ($p->full_billing_address ?? ''));
                                    $partyShipping = trim((string) ($p->full_shipping_address ?? '')) ?: $partyBilling;
                                @endphp
                                <option value="{{ $p->id }}"
                                        data-state-code="{{ $partyState }}"
                                        data-gstin="{{ e($p->gstin ?? '') }}"
                                        data-billing-address="{{ e($partyBilling) }}"
                                        data-shipping-address="{{ e($partyShipping) }}">{{ $p->name }} (GSTIN: {{ $p->gstin ?: 'Unreg' }} - State: {{ $partyState ?: 'N/A' }})</option>
                            @empty
                                <option value="">-- No clients or vendors added yet --</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Document Date *</label>
                        <input type="date" name="document_date" value="{{ date('Y-m-d') }}" required class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Place of Supply (GST State) *</label>
                        @php
                            $firstParty = $parties->first();
                            $defaultPosState = $firstParty?->billing_state_code
                                ?: ($firstParty && preg_match('/^(\d{2})/', (string) $firstParty->gstin, $m) ? $m[1] : $business->state_code);
                            $defaultPosState = str_pad((string) $defaultPosState, 2, '0', STR_PAD_LEFT);
                        @endphp
                        <select name="place_of_supply_state_code" id="createPlaceOfSupplySelect" class="w-full border rounded-lg px-3 py-2">
                            @foreach($states as $code => $name)
                                @php $paddedCode = str_pad((string) $code, 2, '0', STR_PAD_LEFT); @endphp
                                <option value="{{ $paddedCode }}" @selected($defaultPosState === $paddedCode)>{{ $paddedCode }} - {{ $name }}</option>
                            @endforeach
                        </select>
                        <script>
                            function syncBuyerGstState(partySelect) {
                                const posSelect = document.getElementById('createPlaceOfSupplySelect');
                                const billingInput = document.getElementById('createBillingAddressInput');
                                const shippingInput = document.getElementById('createShippingAddressInput');
                                if (!partySelect) return;
                                const opt = partySelect.options[partySelect.selectedIndex];
                                if (!opt) return;

                                let stateCode = (opt.getAttribute('data-state-code') || '').trim();
                                const gstin = (opt.getAttribute('data-gstin') || '').trim();
                                if (!stateCode && /^\d{2}/.test(gstin)) {
                                    stateCode = gstin.substring(0, 2);
                                }
                                if (posSelect && stateCode && Array.from(posSelect.options).some(o => o.value === stateCode)) {
                                    posSelect.value = stateCode;
                                }

                                const billingAddr = (opt.getAttribute('data-billing-address') || '').trim();
                                const shippingAddr = (opt.getAttribute('data-shipping-address') || '').trim() || billingAddr;
                                if (billingInput) {
                                    billingInput.value = billingAddr;
                                }
                                if (shippingInput) {
                                    shippingInput.value = shippingAddr;
                                }
                            }
                            document.addEventListener('DOMContentLoaded', () => {
                                syncBuyerGstState(document.getElementById('createPartySelect'));
                            });
                        </script>
                    </div>
                    <div class="md:col-span-4 bg-indigo-50/60 p-2.5 rounded-xl border border-indigo-200">
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">
                            <i class="fa-solid fa-store mr-1"></i> {{ in_array($docType, ['purchase_bill', 'purchase_order', 'purchase_return']) ? 'Receiving Business Branch & GSTIN' : 'Issuing Business Branch & GSTIN' }}
                        </label>
                        <select name="branch_id" class="w-full border border-indigo-300 rounded-lg px-3 py-2 bg-white text-xs font-semibold">
                            @if(!isset($branches) || !$branches->contains('is_head_office', true))
                                <option value="">Primary Head Office (GSTIN: {{ $business->gstin ?: 'None / Unregistered' }} - State: {{ $business->state_name }})</option>
                            @endif
                            @if(isset($branches))
                                @foreach($branches as $br)
                                    <option value="{{ $br->id }}" @selected(($activeBranchId ?? session('active_branch_id')) == $br->id)>
                                        {{ $br->branch_name }} (GSTIN: {{ $br->gstin ?: 'N/A' }} - {{ $br->state_code }} {{ $br->state_name }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="md:col-span-4 bg-emerald-50/60 p-2.5 rounded-xl border border-emerald-200">
                        <label class="block text-xs font-bold uppercase text-emerald-900 mb-1">
                            <i class="fa-solid fa-building-columns mr-1"></i> Bank Account on Invoice (NEFT / RTGS / UPI QR)
                        </label>
                        <select name="bank_account_id" class="w-full border border-emerald-300 rounded-lg px-3 py-2 bg-white text-xs font-medium">
                            <option value="">Default Business Bank ({{ $business->bank_name ?: 'Primary' }} - {{ $business->bank_account_number ?: 'Default' }})</option>
                            @if(isset($bankAccounts))
                                @foreach($bankAccounts as $ba)
                                    <option value="{{ $ba->id }}">{{ $ba->bank_name }} - {{ $ba->account_number }} ({{ $ba->account_name }}){{ $ba->is_default ? ' [Default]' : '' }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <!-- PO Number, Transport, E-Way Bill Number, Currency, Billing Address & Shipping Address -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-700 mb-1">Invoice Currency</label>
                        <select name="currency_code" x-model="currencyCode" @change="onCurrencyChange()" class="w-full border border-indigo-200 rounded-lg px-3 py-1.5 text-xs font-bold bg-white">
                            @foreach(\App\Models\Invoice::SUPPORTED_CURRENCIES as $cCode => $cMeta)
                                <option value="{{ $cCode }}">{{ $cCode }} ({{ trim($cMeta['symbol']) }}) — {{ $cMeta['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-700 mb-1">Exchange Rate (1 <span x-text="currencyCode"></span> = ? INR)</label>
                        <input type="number" step="0.0001" min="0.0001" name="exchange_rate" x-model="exchangeRate" @input="onExchangeRateChange()" :readonly="currencyCode === 'INR'" class="w-full border border-indigo-200 rounded-lg px-3 py-1.5 font-mono text-xs bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">PO Number</label>
                        <input type="text" name="po_number" value="{{ $business->resolved_invoice_settings['default_po_number'] ?? '' }}" placeholder="e.g. PO/2026/0891" class="w-full border rounded-lg px-3 py-1.5 font-mono text-xs bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Transport (Transporter / Vehicle No.)</label>
                        <input type="text" name="transport_details" value="{{ $business->resolved_invoice_settings['default_transport'] ?? '' }}" placeholder="e.g. VRL Logistics • MH-04-AB-1234" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">E-Way Bill Number</label>
                        <input type="text" name="eway_bill_number" value="{{ $business->resolved_invoice_settings['default_eway_number'] ?? '' }}" placeholder="12-Digit E-Way Bill No." class="w-full border rounded-lg px-3 py-1.5 font-mono text-xs bg-white">
                    </div>
                    <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Billing Address (Auto-filled on Party Select)</label>
                            <input type="text" name="billing_address" id="createBillingAddressInput" placeholder="Auto-filled from Client Profile Billing Address" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Shipping Address (Auto-filled on Party Select)</label>
                            <input type="text" name="shipping_address" id="createShippingAddressInput" placeholder="Auto-filled from Client Profile Shipping Address" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">
                        </div>
                    </div>
                </div>

                <!-- Dynamic Line Items Table -->
                <div class="border rounded-xl overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 uppercase text-slate-600">
                            <tr>
                                <th class="p-2.5" x-text="serviceMode ? 'Service (SAC)' : 'Product (HSN)'">Product (HSN)</th>
                                <th class="p-2.5" x-text="serviceMode ? 'Unit / Billing' : 'Unit'">Unit</th>
                                <th class="p-2.5" x-text="serviceMode ? 'Qty / Days' : 'Qty'">Qty</th>
                                <th class="p-2.5">Rate (<span x-text="currSymbol().trim()"></span>)</th>
                                <th class="p-2.5">Disc (%)</th>
                                <th class="p-2.5">GST (%)</th>
                                <th class="p-2.5 text-right">Amount (<span x-text="currSymbol().trim()"></span>)</th>
                                <th class="p-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <tr>
                                    <td class="p-2 space-y-1">
                                        <select :name="`items[${idx}][product_id]`" x-model="row.product_id" @change="onProductChange(row)" class="w-full border rounded px-2 py-1.5">
                                            <option value="" x-text="serviceMode ? '-- + Add New Service (Not in Inventory) --' : '-- + Add New Product (Not in Inventory) --'"></option>
                                            <template x-for="prod in filteredProducts()" :key="prod.id">
                                                <option :value="prod.id" :selected="String(row.product_id) === String(prod.id)"
                                                        x-text="prod.name + ' (' + (prod.item_type === 'service' ? 'SAC: ' + (prod.hsn_sac_code || '9985') : 'HSN: ' + (prod.hsn_sac_code || 'N/A')) + ')'"></option>
                                            </template>
                                        </select>
                                        <template x-if="row.product_id">
                                            <input type="hidden" :name="`items[${idx}][item_type]`" :value="(row.is_labour || serviceMode) ? 'service' : (row.item_type || 'product')">
                                        </template>
                                        <template x-if="!row.product_id">
                                            <div class="grid grid-cols-6 gap-1">
                                                <select :name="`items[${idx}][item_type]`" x-model="row.item_type" class="col-span-2 border border-indigo-300 bg-indigo-50/40 rounded px-1.5 py-1 text-[11px] font-bold">
                                                    <option value="product" x-show="!serviceMode">Product (Stock)</option>
                                                    <option value="service" x-show="serviceMode">Service (SAC)</option>
                                                </select>
                                                <input type="text" :name="`items[${idx}][name]`" x-model="row.name" required :placeholder="serviceMode ? 'New Service Name' : 'New Product Name'" class="col-span-3 border border-amber-300 bg-amber-50/40 rounded px-2 py-1 text-[11px] font-semibold">
                                                <input type="text" :name="`items[${idx}][hsn_sac_code]`" x-model="row.hsn_sac_code" :placeholder="serviceMode ? 'SAC' : 'HSN'" class="border border-amber-300 bg-amber-50/40 rounded px-1.5 py-1 text-[11px] font-mono">
                                            </div>
                                        </template>
                                        <input type="text" :name="`items[${idx}][description]`" x-model="row.description"
                                               :placeholder="isPerDayRow(row) ? 'Service / work details (e.g. 10 Days Site Support)' : 'Optional item note'"
                                               class="w-full border border-slate-200 rounded px-2 py-1 text-[11px] text-slate-600">
                                    </td>
                                    <td class="p-2 space-y-1">
                                        <select :name="`items[${idx}][unit_id]`" x-model="row.unit_id" class="w-full border rounded px-2 py-1.5">
                                            <template x-for="u in filteredUnits()" :key="u.id">
                                                <option :value="u.id" :selected="String(row.unit_id) === String(u.id)" x-text="u.short_name + ' (' + u.name + ')'"></option>
                                            </template>
                                        </select>
                                        <button type="button" x-show="serviceMode" @click="toggleLabour(row)"
                                                class="px-2 py-0.5 rounded text-[10px] font-bold border transition"
                                                :class="isPerDayRow(row) ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-slate-50 text-slate-500 border-slate-200'">
                                            <i class="fa-solid fa-helmet-safety mr-1"></i>
                                            <span x-text="isPerDayRow(row) ? 'Per-Day Labour ON' : 'Per-Day Mode'"></span>
                                        </button>
                                    </td>
                                    <td class="p-2">
                                        <div class="text-[10px] font-bold uppercase mb-0.5" :class="isPerDayRow(row) ? 'text-amber-700' : 'text-slate-400'"
                                             x-text="qtyLabel(row)"></div>
                                        <input type="number" step="0.001" :name="`items[${idx}][quantity]`" x-model="row.quantity" required class="w-24 border rounded px-2 py-1.5 font-mono">
                                    </td>
                                    <td class="p-2">
                                        <div class="text-[10px] font-bold uppercase mb-0.5" :class="isPerDayRow(row) ? 'text-amber-700' : 'text-slate-400'"
                                             x-text="rateLabel(row)"></div>
                                        <input type="number" step="0.01" :name="`items[${idx}][unit_price]`" x-model="row.unit_price" required class="w-28 border rounded px-2 py-1.5 font-mono">
                                    </td>
                                    <td class="p-2">
                                        <input type="number" step="0.01" :name="`items[${idx}][discount_percent]`" x-model="row.discount_percent" class="w-16 border rounded px-2 py-1.5 font-mono">
                                    </td>
                                    <td class="p-2">
                                        <select :name="`items[${idx}][gst_rate]`" x-model="row.gst_rate" class="w-20 border rounded px-2 py-1.5 font-mono">
                                            @foreach([0, 5, 12, 18, 28] as $r)
                                                <option value="{{ $r }}">{{ $r }}%</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="p-2 text-right font-mono">
                                        <div class="font-bold text-slate-900"><span x-text="currSymbol()"></span><span x-text="rowTotal(row).toFixed(2)"></span></div>
                                        <div class="text-[10px] text-slate-500" x-show="isPerDayRow(row)">
                                            <span x-text="row.quantity"></span>d &times; <span x-text="currSymbol()"></span><span x-text="Number(row.unit_price || 0).toFixed(2)"></span> = <span x-text="currSymbol()"></span><span x-text="rowBase(row).toFixed(2)"></span>
                                        </div>
                                    </td>
                                    <td class="p-2 text-center">
                                        <button type="button" @click="if(rows.length > 1) rows.splice(idx, 1)" class="text-rose-600 hover:text-rose-800">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <div class="p-2.5 bg-slate-50 border-t flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="addProductRow()"
                                    class="px-3 py-1 bg-white border rounded text-xs font-semibold text-indigo-600 hover:bg-indigo-50">
                                + Add Line Item
                            </button>
                            <button type="button" x-show="serviceMode" @click="addLabourRow()"
                                    class="px-3 py-1 bg-amber-50 border border-amber-300 rounded text-xs font-bold text-amber-800 hover:bg-amber-100">
                                <i class="fa-solid fa-helmet-safety mr-1"></i> + Add Labour Service (Days &times; Daily Rate)
                            </button>
                        </div>
                        <div class="text-xs font-bold text-slate-800">
                            Estimated Grand Total: <span class="font-mono text-indigo-700 text-sm"><span x-text="currSymbol()"></span><span x-text="grandTotal().toLocaleString('en-IN')"></span></span>
                            <span x-show="currencyCode !== 'INR'" x-cloak class="ml-2 text-xs text-slate-500 font-mono" x-text="'(≈ ₹' + Math.round(grandTotal() * parseFloat(exchangeRate || 1)).toLocaleString('en-IN') + ' INR)'"></span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Shipping / Freight Charges (₹)</label>
                        <input type="number" step="0.01" name="shipping_charges" x-model="shippingCharges" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Instant Payment Received (₹)</label>
                        <input type="number" step="0.01" name="initial_payment_amount" value="0" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Payment Mode / Gateway</label>
                        <select name="payment_mode" class="w-full border rounded-lg px-3 py-2">
                            <option value="upi_qr">UPI ID (Scan &amp; Pay)</option>
                            <option value="cashfree">Cashfree PG (UPI, Cards, NetBanking)</option>
                            <option value="payu">PayU India PG (Cards, UPI, NetBanking)</option>
                            <option value="razorpay">Razorpay PG (Cards, UPI, NetBanking)</option>
                            <option value="bank_transfer">NEFT / RTGS / IMPS Bank Transfer</option>
                            <option value="cash">Cash Counter</option>
                            <option value="cheque">Cheque / DD</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white font-semibold rounded-lg">Save & Generate GST Document</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Receive Payment & Create Receipt Voucher Modal --}}
    <div x-show="showReceivePaymentModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" @keydown.escape.window="showReceivePaymentModal = false">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl" @click.away="showReceivePaymentModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900"><i class="fa-solid fa-hand-holding-dollar text-emerald-600 mr-1.5"></i>Payment Received &amp; Receipt Voucher</h3>
                <button type="button" @click="showReceivePaymentModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('payments.store') }}" class="space-y-3 text-xs">
                @csrf
                <input type="hidden" name="payment_type" value="payment_received">
                <input type="hidden" name="invoice_id" :value="payInvoice.id">
                <input type="hidden" name="party_id" :value="payInvoice.party_id">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div>Invoice: <strong class="font-mono text-indigo-700" x-text="'#' + payInvoice.doc_number"></strong></div>
                    <div>Party: <strong x-text="payInvoice.party_name"></strong></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Amount Received (₹) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="payInvoice.amount" required class="w-full border rounded-lg px-3 py-2 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Receipt Date *</label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Payment Mode *</label>
                    <select name="payment_mode" required class="w-full border rounded-lg px-3 py-2 bg-white">
                        <option value="upi_qr">UPI / QR Code</option>
                        <option value="bank_transfer">Bank Transfer (NEFT / RTGS / IMPS)</option>
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque / DD</option>
                        <option value="razorpay">Razorpay</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Transaction / UTR / Cheque No.</label>
                    <input type="text" name="gateway_transaction_id" class="w-full border rounded-lg px-3 py-2 font-mono" placeholder="Optional reference">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Notes</label>
                    <input type="text" name="reference_notes" class="w-full border rounded-lg px-3 py-2" placeholder="Payment received">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showReceivePaymentModal = false" class="px-4 py-2 border rounded-xl font-bold text-slate-600">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">Mark Paid &amp; Create Receipt Voucher</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
