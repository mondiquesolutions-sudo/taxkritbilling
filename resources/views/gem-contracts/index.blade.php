@extends('layouts.app')
@section('title', 'GeM Contracts (AI Reader, Client & Inventory Mapping)')

@section('content')
@php
    $partyMap = $parties->mapWithKeys(fn($p) => [
        $p->id => [
            'name'    => $p->company_name ?: $p->name,
            'address' => $p->billing_address ?: $p->shipping_address ?: '',
            'gstin'   => $p->gstin ?: '',
        ]
    ]);
    $productMap = $products->mapWithKeys(fn($prod) => [
        $prod->id => [
            'name'        => $prod->name,
            'hsn'         => $prod->hsn_sac_code ?: '9999',
            'unit'        => $prod->primaryUnit?->short_name ?: 'PCS',
            'sales_price' => (float) $prod->sales_price,
            'gst_rate'    => (float) $prod->gst_rate,
        ]
    ]);
@endphp

<div class="space-y-6" x-data="{
    extracting: false,
    extractMsg: '',
    extractErr: '',
    partyMap: {{ \Illuminate\Support\Js::from($partyMap) }},
    productMap: {{ \Illuminate\Support\Js::from($productMap) }},
    form: {
        contract_number: '',
        contract_date: '{{ date('Y-m-d') }}',
        buyer_organization: '',
        buyer_address: '',
        buyer_gstin: '',
        party_id: '',
        product_name: '',
        hsn_sac_code: '9999',
        quantity: 1,
        unit: 'PCS',
        unit_price: 0,
        gst_rate: 18,
        gst_included: true,
        product_id: '',
        amount: 0,
        notes: ''
    },
    onPartySelect() {
        const p = this.partyMap[this.form.party_id];
        if (!p) return;
        this.form.buyer_organization = p.name;
        if (p.address) this.form.buyer_address = p.address;
        if (p.gstin) this.form.buyer_gstin = p.gstin;
    },
    onProductSelect() {
        const pr = this.productMap[this.form.product_id];
        if (!pr) return;
        this.form.product_name = pr.name;
        this.form.hsn_sac_code = pr.hsn;
        this.form.unit = pr.unit;
        this.form.gst_rate = pr.gst_rate;
        if (this.form.unit_price == 0) {
            this.form.unit_price = this.form.gst_included ? Number((pr.sales_price * (1 + pr.gst_rate / 100)).toFixed(2)) : pr.sales_price;
        }
        this.recalcTotal();
    },
    recalcTotal() {
        const q = parseFloat(this.form.quantity || 0);
        const p = parseFloat(this.form.unit_price || 0);
        const g = parseFloat(this.form.gst_rate || 0);
        if (this.form.gst_included) {
            this.form.amount = (q * p).toFixed(2);
        } else {
            this.form.amount = (q * p * (1 + g / 100)).toFixed(2);
        }
    },
    async extractContract() {
        const fileEl = document.getElementById('gemContractFile');
        if (!fileEl.files.length) {
            this.extractErr = 'Please select a GeM Contract PDF or Image first.';
            return;
        }
        this.extracting = true;
        this.extractErr = '';
        this.extractMsg = '';
        const fd = new FormData();
        const file = fileEl.files[0];
        fd.append('file_name', file.name);

        let gotBrowserText = false;
        // Extract text locally in-browser using PDF.js (100% free, handles all fonts/CMaps & avoids ModSecurity 403)
        if (file.name.toLowerCase().endsWith('.pdf') && window.pdfjsLib) {
            try {
                window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                const buf = await file.arrayBuffer();
                const pdf = await window.pdfjsLib.getDocument({ data: buf }).promise;
                const maxPages = Math.min(pdf.numPages, 4);
                let fullText = '';
                for (let p = 1; p <= maxPages; p++) {
                    const page = await pdf.getPage(p);
                    const tc = await page.getTextContent();
                    fullText += tc.items.map(it => it.str + (it.hasEOL ? '\n' : ' ')).join('') + '\n';
                }
                if (fullText.trim().length > 40) {
                    const b64 = btoa(unescape(encodeURIComponent(fullText)));
                    fd.append('extracted_text_b64', b64);
                    gotBrowserText = true;
                }
            } catch (pdfErr) {
                console.warn('PDF.js local extraction notice:', pdfErr);
            }
        }

        if (!gotBrowserText) {
            fd.append('contract_file', file);
        }

        try {
            const res = await fetch('{{ route('gem-contracts.ai-extract') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: fd
            });
            const rawText = await res.text();
            let json = {};
            try { json = JSON.parse(rawText); } catch (_) {
                this.extracting = false;
                this.extractErr = 'Server returned unexpected response (' + res.status + '). Please refresh and try again.';
                return;
            }
            this.extracting = false;
            if (res.ok && json.success) {
                this.form = { ...this.form, ...json.data };
                this.extractMsg = json.message || 'GeM Contract fields auto-filled by AI!';
            } else {
                this.extractErr = json.message || 'Failed to read GeM Contract.';
            }
        } catch (e) {
            this.extracting = false;
            this.extractErr = 'Network error while reading GeM Contract.';
        }
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-landmark text-indigo-600"></i>
                GeM Contract Management (AI Auto-Fill &amp; Mapping)
            </h1>
            <p class="text-sm text-slate-500">Upload a GeM Contract PDF/Image to auto-extract Contract No, Date, Buyer Org &amp; Address, Product, Unit, Price &amp; GST, map to Client &amp; Inventory, and convert to Invoice in 1 click.</p>
        </div>
    </div>

    <!-- Step 1: AI GeM Contract Upload & Auto-Fill -->
    <div class="bg-gradient-to-r from-indigo-50 via-purple-50 to-sky-50 rounded-2xl border border-indigo-200 p-5 space-y-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-black text-indigo-950 flex items-center gap-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-indigo-600"></i>
                    1. AI GeM Contract Reader (PDF / Image)
                </h2>
                <p class="text-xs text-indigo-700">Priority #1 OpenAI (`OPENAI_API_KEY`) &amp; Gemini AI reads Contract Number, Date, Buyer Organization &amp; Address, Product Name, Unit, Unit Price, GST &amp; Total Amount.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="file" id="gemContractFile" accept=".pdf,.jpg,.jpeg,.png,.webp" class="border border-indigo-300 bg-white rounded-xl px-3 py-1.5 text-xs">
                <button type="button" @click="extractContract()" :disabled="extracting"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow-sm inline-flex items-center gap-2 disabled:opacity-50">
                    <i class="fa-solid" :class="extracting ? 'fa-spinner fa-spin' : 'fa-robot'"></i>
                    <span x-text="extracting ? 'AI Extracting...' : 'Auto-Fill with AI'"></span>
                </button>
            </div>
        </div>

        <template x-if="extractMsg">
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span x-text="extractMsg"></span>
            </div>
        </template>
        <template x-if="extractErr">
            <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span x-text="extractErr"></span>
            </div>
        </template>
    </div>

    <!-- Step 2: GeM Contract Form + Client & Inventory Mapping -->
    <form action="{{ route('gem-contracts.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-3">
            <h2 class="text-base font-bold text-slate-800">2. Contract Details, Client Mapping &amp; Inventory Mapping</h2>
            <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-sm inline-flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i> Save Contract &amp; Map Client + Inventory
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Contract Number *</label>
                <input type="text" name="contract_number" x-model="form.contract_number" required placeholder="GEMC-5116877..." class="w-full border rounded-xl px-3 py-2 font-mono font-bold">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Contract Date *</label>
                <input type="date" name="contract_date" x-model="form.contract_date" required class="w-full border rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Total Contract Amount (₹) *</label>
                <input type="number" step="0.01" name="amount" x-model="form.amount" required class="w-full border rounded-xl px-3 py-2 font-mono font-bold text-indigo-700">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Buyer GSTIN (Optional)</label>
                <input type="text" name="buyer_gstin" x-model="form.buyer_gstin" placeholder="07AAACG..." class="w-full border rounded-xl px-3 py-2 font-mono uppercase">
            </div>

            <!-- Buyer Organization & Client Mapping -->
            <div class="md:col-span-2">
                <label class="block font-bold uppercase text-slate-600 mb-1">Buyer Organization Name *</label>
                <input type="text" name="buyer_organization" x-model="form.buyer_organization" required placeholder="Ministry / Department / Organization" class="w-full border rounded-xl px-3 py-2">
            </div>
            <div class="md:col-span-2">
                <label class="block font-bold uppercase text-indigo-700 mb-1">Map Buyer to Client Master</label>
                <select name="party_id" x-model="form.party_id" @change="onPartySelect()" class="w-full border border-indigo-300 rounded-xl px-3 py-2 bg-indigo-50/40 font-semibold">
                    <option value="">-- Auto-Create / Match Client by Organization Name --</option>
                    @foreach($parties as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} {{ $p->gstin ? '(' . $p->gstin . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4">
                <label class="block font-bold uppercase text-slate-600 mb-1">Buyer / Consignee Address</label>
                <textarea name="buyer_address" x-model="form.buyer_address" rows="2" placeholder="Full office / delivery address" class="w-full border rounded-xl px-3 py-2"></textarea>
            </div>

            <!-- Product, Unit, Unit Price with GST & Inventory Mapping -->
            <div class="md:col-span-2">
                <label class="block font-bold uppercase text-slate-600 mb-1">Product / Item Name *</label>
                <input type="text" name="product_name" x-model="form.product_name" required placeholder="Item description from GeM Contract" class="w-full border rounded-xl px-3 py-2">
            </div>
            <div class="md:col-span-2">
                <label class="block font-bold uppercase text-emerald-700 mb-1">Map Product to Inventory Master</label>
                <select name="product_id" x-model="form.product_id" @change="onProductSelect()" class="w-full border border-emerald-300 rounded-xl px-3 py-2 bg-emerald-50/40 font-semibold">
                    <option value="">-- Auto-Create / Match Product in Inventory --</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->primaryUnit?->short_name ?? 'PCS' }} • ₹{{ number_format((float)$prod->sales_price, 2) }} + {{ $prod->gst_rate }}% GST)</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">HSN / SAC Code</label>
                <input type="text" name="hsn_sac_code" x-model="form.hsn_sac_code" class="w-full border rounded-xl px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Quantity *</label>
                <input type="number" step="0.001" name="quantity" x-model="form.quantity" @input="recalcTotal()" required class="w-full border rounded-xl px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Unit *</label>
                <input type="text" name="unit" x-model="form.unit" required list="gemUnitSuggestions" class="w-full border rounded-xl px-3 py-2 uppercase font-bold">
                <datalist id="gemUnitSuggestions">
                    @foreach($units as $u)
                        <option value="{{ $u->short_name }}">
                    @endforeach
                    <option value="PCS"><option value="NOS"><option value="SET"><option value="KG"><option value="BOX">
                </datalist>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold uppercase text-slate-600 mb-1">Unit Price (₹) *</label>
                    <input type="number" step="0.01" name="unit_price" x-model="form.unit_price" @input="recalcTotal()" required class="w-full border rounded-xl px-2.5 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold uppercase text-slate-600 mb-1">GST % *</label>
                    <input type="number" step="0.01" name="gst_rate" x-model="form.gst_rate" @input="recalcTotal()" required class="w-full border rounded-xl px-2.5 py-2 font-mono">
                </div>
            </div>

            <div class="md:col-span-4 flex flex-wrap items-center justify-between gap-3 pt-1">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="gst_included" value="1" x-model="form.gst_included" @change="recalcTotal()" class="rounded border-slate-300 text-indigo-600">
                    Unit Price includes GST (GeM standard inclusive rate — automatically extracts base rate for Inventory &amp; GST Tax Invoice)
                </label>
            </div>
        </div>
    </form>

    <!-- Step 3: Saved GeM Contracts List -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Saved GeM Contracts ({{ $contracts->count() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] border-b">
                    <tr>
                        <th class="px-4 py-3">Contract # &amp; Date</th>
                        <th class="px-4 py-3">Buyer Organization (Client)</th>
                        <th class="px-4 py-3">Product &amp; Inventory Map</th>
                        <th class="px-4 py-3 text-right">Qty &times; Unit Price</th>
                        <th class="px-4 py-3 text-right">Total Amount</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($contracts as $c)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-mono font-bold text-indigo-700">{{ $c->contract_number }}</div>
                                <div class="text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($c->contract_date)->format('d-M-Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $c->buyer_organization }}</div>
                                <div class="text-[11px] text-slate-500 truncate max-w-xs">{{ $c->buyer_address }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $c->product_name }}</div>
                                <div class="text-[11px] text-emerald-700 font-semibold">
                                    Unit: {{ $c->unit }} • GST: {{ $c->gst_rate }}%
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                {{ (float)$c->quantity }} {{ $c->unit }} &times; ₹{{ number_format((float)$c->unit_price, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format((float)$c->total_amount, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                @if($c->invoice_id)
                                    <a href="{{ route('invoices.show', $c->invoice_id) }}" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg font-semibold hover:bg-emerald-100">
                                        <i class="fa-solid fa-eye mr-1"></i> View Invoice
                                    </a>
                                @else
                                    <form action="{{ route('gem-contracts.convert', $c->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="target_type" value="proforma_invoice">
                                        <button type="submit" class="px-2.5 py-1 bg-purple-50 text-purple-700 border border-purple-200 rounded-lg font-semibold hover:bg-purple-100">
                                            To Proforma
                                        </button>
                                    </form>
                                    <form action="{{ route('gem-contracts.convert', $c->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="target_type" value="sales_invoice">
                                        <button type="submit" class="px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg font-semibold hover:bg-indigo-100">
                                            To Sales Invoice
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('gem-contracts.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this GeM Contract?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-1 bg-rose-50 text-rose-700 rounded-lg font-semibold hover:bg-rose-100">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No GeM Contracts saved yet. Upload a contract above to auto-fill with AI.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
@endsection
