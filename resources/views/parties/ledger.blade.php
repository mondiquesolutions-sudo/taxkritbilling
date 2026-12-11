@extends('layouts.app')
@section('title', 'Client Profile, Billing & Shipping Address & Ledger - ' . $party->name)

@section('content')
@php
    $states = \App\Services\GstCalculationAndReportService::GST_STATES;
@endphp
<div class="space-y-6" x-data="{ editProfile: false }">
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200">
        <div>
            <div class="text-xs font-bold uppercase text-indigo-600">{{ strtoupper($party->party_type) }} PROFILE & LEDGER STATEMENT ({{ $party->party_code }})</div>
            <h1 class="text-xl font-bold text-slate-900">{{ $party->name }}</h1>
            <div class="text-xs text-slate-500 font-mono mt-1">
                GSTIN: {{ $party->gstin ?: 'Unregistered' }} | PAN: {{ $party->pan_number ?: 'N/A' }} | FSSAI: {{ $party->fssai_license ?: 'N/A' }} | Phone: {{ $party->phone }}
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-6 text-right">
            <div>
                <div class="text-xs uppercase text-slate-400">Receivable (Dr)</div>
                <div class="text-lg font-black text-emerald-700 font-mono">₹{{ number_format($party->current_receivable, 2) }}</div>
            </div>
            <div>
                <div class="text-xs uppercase text-slate-400">Payable (Cr)</div>
                <div class="text-lg font-black text-rose-700 font-mono">₹{{ number_format($party->current_payable, 2) }}</div>
            </div>
            <button @click="editProfile = !editProfile" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit Billing & Shipping Address
            </button>
        </div>
    </div>

    <!-- Client Billing Address & Shipping Address Display Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="font-black uppercase text-slate-700 mb-1">
                <i class="fa-solid fa-file-invoice text-indigo-600 mr-1.5"></i>Billing Address
            </div>
            <p class="text-sm font-semibold text-slate-900">{{ $party->billing_address ?: 'N/A' }}</p>
            <p class="text-slate-600 mt-0.5">
                {{ $party->billing_city }} {{ $party->billing_pincode ? '- ' . $party->billing_pincode : '' }}
                • State: <strong>{{ $party->billing_state_code }} - {{ $party->billing_state_name }}</strong>
            </p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-indigo-200 shadow-sm">
            <div class="font-black uppercase text-indigo-900 mb-1">
                <i class="fa-solid fa-truck-fast text-indigo-600 mr-1.5"></i>Shipping Address (Delivery / Consignee)
            </div>
            <p class="text-sm font-semibold text-slate-900">{{ $party->shipping_address ?: ($party->billing_address ?: 'N/A') }}</p>
            <p class="text-slate-600 mt-0.5">
                {{ $party->shipping_city ?: $party->billing_city }} {{ ($party->shipping_pincode ?: $party->billing_pincode) ? '- ' . ($party->shipping_pincode ?: $party->billing_pincode) : '' }}
                • State: <strong>{{ $party->shipping_state_code ?: $party->billing_state_code }} - {{ $party->shipping_state_name ?: $party->billing_state_name }}</strong>
            </p>
        </div>
    </div>

    <!-- Inline Edit Client Profile (Billing Address & Shipping Address) -->
    <form x-show="editProfile" action="{{ route('parties.update', $party->id) }}" method="POST"
          x-data="{
            pGstin: '{{ $party->gstin }}',
            pName: '{{ addslashes($party->name) }}',
            pPhone: '{{ addslashes($party->phone) }}',
            pAddr: '{{ addslashes($party->billing_address ?? '') }}',
            pCity: '{{ addslashes($party->billing_city ?? '') }}',
            pState: '{{ $party->billing_state_code ?? '27' }}',
            pPin: '{{ $party->billing_pincode ?? '' }}',
            sAddr: '{{ addslashes($party->shipping_address ?? ($party->billing_address ?? '')) }}',
            sCity: '{{ addslashes($party->shipping_city ?? ($party->billing_city ?? '')) }}',
            sState: '{{ $party->shipping_state_code ?? ($party->billing_state_code ?? '27') }}',
            sPin: '{{ $party->shipping_pincode ?? ($party->billing_pincode ?? '') }}',
            fetchingGstin: false,
            gstinMsg: '',
            gstinStatus: '',
            syncFromGstin() {
                const g = (this.pGstin || '').toUpperCase().trim();
                this.pGstin = g;
                if (g.length >= 2) {
                    const st = g.substring(0, 2);
                    if (/^\d{2}$/.test(st)) {
                        this.pState = st;
                        this.sState = st;
                    }
                }
                if (g.length === 15) {
                    this.fetchGstDetails();
                }
            },
            fetchGstDetails() {
                const g = (this.pGstin || '').toUpperCase().trim();
                if (g.length < 15) return;
                this.fetchingGstin = true;
                this.gstinStatus = 'loading';
                this.gstinMsg = 'Connecting to GSTIN API...';
                fetch('/parties/lookup-gstin/' + encodeURIComponent(g), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    this.fetchingGstin = false;
                    const d = (data && data.data) ? data.data : data;
                    if (d && (d.success || d.valid || d.legal_name)) {
                        this.gstinStatus = 'success';
                        const legal = d.legal_name || d.trade_name || '';
                        const status = d.registration_status || d.status || 'Active';
                        this.gstinMsg = 'GSTIN Verified: ' + (legal || g) + ' (' + status + ')';
                        if (legal) this.pName = legal;
                        if (d.state_code) {
                            this.pState = String(d.state_code).padStart(2, '0');
                            this.sState = this.pState;
                        }
                        if (d.city) {
                            this.pCity = d.city;
                            this.sCity = d.city;
                        }
                        if (d.pincode) {
                            this.pPin = d.pincode;
                            this.sPin = d.pincode;
                        }
                        const addr = d.billing_address || d.address || d.principal_place_address || '';
                        if (addr) {
                            this.pAddr = addr;
                            this.sAddr = addr;
                        }
                    } else {
                        this.gstinStatus = 'info';
                        this.gstinMsg = (d && d.message) ? d.message : 'Offline format verified.';
                    }
                })
                .catch(() => {
                    this.fetchingGstin = false;
                    this.gstinStatus = 'info';
                    this.gstinMsg = 'Offline parsed state code ' + this.pState;
                });
            }
          }"
          class="bg-white p-6 rounded-2xl border border-indigo-200 shadow-sm space-y-4 text-sm" style="display: none;">
        @csrf
        @method('PUT')
        <div class="flex items-center justify-between border-b pb-2.5">
            <h3 class="font-bold text-slate-900"><i class="fa-solid fa-location-dot text-indigo-600 mr-1.5"></i>Update Client Profile — Billing Address & Shipping Address</h3>
            <button type="button" @click="editProfile = false" class="text-xs text-slate-500 hover:text-slate-800">Close</button>
        </div>

        <div class="bg-gradient-to-r from-indigo-50 to-blue-50 p-3.5 rounded-xl border border-indigo-200">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label class="block text-xs font-bold uppercase text-indigo-900">
                    15-Digit GSTIN (Auto-Fetch Details & Fill Form)
                </label>
                <button type="button" @click="fetchGstDetails()" :disabled="fetchingGstin || pGstin.length < 15"
                        class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm inline-flex items-center gap-1.5 disabled:opacity-50">
                    <i class="fa-solid" :class="fetchingGstin ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-down'"></i>
                    <span x-text="fetchingGstin ? 'Fetching...' : 'Fetch via GST API'"></span>
                </button>
            </div>
            <input type="text" name="gstin" x-model="pGstin" @input="syncFromGstin()" @blur="if(pGstin.length===15) fetchGstDetails()" maxlength="15" class="w-full border rounded-lg px-3 py-2 font-mono uppercase bg-white">
            <template x-if="gstinMsg">
                <div class="mt-2 text-xs flex items-center gap-1.5" :class="gstinStatus === 'success' ? 'text-emerald-700 font-bold' : (gstinStatus === 'loading' ? 'text-indigo-600 font-bold' : 'text-slate-600')">
                    <i class="fa-solid" :class="gstinStatus === 'success' ? 'fa-circle-check text-emerald-600' : (gstinStatus === 'loading' ? 'fa-spinner fa-spin text-indigo-600' : 'fa-circle-info text-indigo-600')"></i>
                    <span x-text="gstinMsg"></span>
                </div>
            </template>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="md:col-span-2">
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Client / Firm Name *</label>
                <input type="text" name="name" x-model="pName" required class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Phone *</label>
                <input type="text" name="phone" x-model="pPhone" required class="w-full border rounded-lg px-3 py-2">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="text-xs font-black uppercase text-slate-800">1. Billing Address</div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Billing Street Address</label>
                    <input type="text" name="billing_address" x-model="pAddr" class="w-full border rounded-lg px-3 py-2 bg-white">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">City</label>
                        <input type="text" name="billing_city" x-model="pCity" class="w-full border rounded-lg px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">State *</label>
                        <select name="billing_state_code" x-model="pState" class="w-full border rounded-lg px-2 py-1.5 bg-white text-xs">
                            @foreach($states as $code => $name)
                                <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Pincode</label>
                        <input type="text" name="billing_pincode" x-model="pPin" class="w-full border rounded-lg px-2.5 py-1.5 font-mono bg-white">
                    </div>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-indigo-50/50 border border-indigo-200 space-y-3">
                <div class="text-xs font-black uppercase text-indigo-950">2. Shipping Address</div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Shipping Street Address</label>
                    <input type="text" name="shipping_address" x-model="sAddr" class="w-full border rounded-lg px-3 py-2 bg-white">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">City</label>
                        <input type="text" name="shipping_city" x-model="sCity" class="w-full border rounded-lg px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">State</label>
                        <select name="shipping_state_code" x-model="sState" class="w-full border rounded-lg px-2 py-1.5 bg-white text-xs">
                            @foreach($states as $code => $name)
                                <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Pincode</label>
                        <input type="text" name="shipping_pincode" x-model="sPin" class="w-full border rounded-lg px-2.5 py-1.5 font-mono bg-white">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="editProfile = false" class="px-4 py-2 border rounded-lg text-xs font-semibold">Cancel</button>
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-xs">Save Billing & Shipping Address</button>
        </div>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-bold text-slate-800 mb-3">Invoices, Returns, Quotations & POs</h3>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                    <tr>
                        <th class="p-2">Voucher</th>
                        <th class="p-2">Type</th>
                        <th class="p-2">Date</th>
                        <th class="p-2 text-right">Total</th>
                        <th class="p-2 text-right">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($party->invoices as $inv)
                        <tr>
                            <td class="p-2 font-mono font-bold"><a href="{{ route('invoices.show', $inv->id) }}" class="text-indigo-600 hover:underline">{{ $inv->document_number }}</a></td>
                            <td class="p-2">{{ $inv->document_type_label }}</td>
                            <td class="p-2">{{ $inv->document_date->format('d M Y') }}</td>
                            <td class="p-2 text-right font-mono">₹{{ number_format($inv->grand_total, 2) }}</td>
                            <td class="p-2 text-right font-mono text-rose-600">₹{{ number_format($inv->balance_due, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-bold text-slate-800 mb-3">Payments & Gateway Receipts</h3>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                    <tr>
                        <th class="p-2">Receipt No</th>
                        <th class="p-2">Date</th>
                        <th class="p-2">Gateway / Mode</th>
                        <th class="p-2 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($party->payments as $pay)
                        <tr>
                            <td class="p-2 font-mono font-bold">{{ $pay->payment_number }}</td>
                            <td class="p-2">{{ $pay->payment_date->format('d M Y') }}</td>
                            <td class="p-2 uppercase font-semibold">{{ $pay->payment_mode }}</td>
                            <td class="p-2 text-right font-mono font-bold text-emerald-700">₹{{ number_format($pay->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
