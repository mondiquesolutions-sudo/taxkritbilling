@extends('layouts.app')
@section('title', 'Client & Vendor Master Directory - GSTIN, Ledgers & Credit Tracking')

@section('content')
<div class="space-y-6" x-data="{ showPartyModal: false }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Client & Vendor Master Directory</h1>
            <p class="text-sm text-slate-500">Manage B2B/B2C Customers & Suppliers, GSTIN, PAN, FSSAI, DUNS, Credit Limits, and Party Ledgers.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('parties.index') }}" class="px-3.5 py-2 border rounded-xl text-xs font-semibold {{ !$type ? 'bg-slate-900 text-white' : 'bg-white' }}">All Parties</a>
            <a href="{{ route('parties.index', ['type' => 'client']) }}" class="px-3.5 py-2 border rounded-xl text-xs font-semibold {{ $type === 'client' ? 'bg-slate-900 text-white' : 'bg-white' }}">Clients</a>
            <a href="{{ route('parties.index', ['type' => 'vendor']) }}" class="px-3.5 py-2 border rounded-xl text-xs font-semibold {{ $type === 'vendor' ? 'bg-slate-900 text-white' : 'bg-white' }}">Vendors</a>
            <button @click="showPartyModal = true" class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-user-plus mr-1"></i> + Add Client / Vendor
            </button>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">Code & Party Name</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">GSTIN / PAN / FSSAI</th>
                        <th class="px-4 py-3">Billing Address & Shipping Address</th>
                        <th class="px-4 py-3 text-right">Receivable (Dr)</th>
                        <th class="px-4 py-3 text-right">Payable (Cr)</th>
                        <th class="px-4 py-3 text-right">Profile & Ledger</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($parties as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $p->party_code }} | {{ $p->phone }} | {{ $p->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase {{ $p->party_type === 'vendor' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800' }}">
                                    {{ $p->party_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono">
                                <div>GSTIN: <strong>{{ $p->gstin ?: 'Unregistered' }}</strong></div>
                                <div class="text-slate-500">PAN: {{ $p->pan_number ?: 'N/A' }} | FSSAI: {{ $p->fssai_license ?: 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs space-y-1 max-w-xs">
                                <div>
                                    <span class="font-bold text-slate-700">Billing:</span>
                                    <span class="text-slate-600">{{ $p->full_billing_address ?: ($p->billing_state_code . ' - ' . $p->billing_state_name) }}</span>
                                </div>
                                <div>
                                    <span class="font-bold text-indigo-700">Shipping:</span>
                                    <span class="text-slate-600">{{ $p->full_shipping_address ?: ($p->billing_state_code . ' - ' . $p->billing_state_name) }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">₹{{ number_format($p->current_receivable, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-rose-700">₹{{ number_format($p->current_payable, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('parties.ledger', $p->id) }}" class="px-3 py-1 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded text-xs font-semibold">
                                        Profile & Statement
                                    </a>
                                    <form action="{{ route('parties.destroy', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete {{ addslashes($p->name) }}? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete Party" class="px-2.5 py-1 bg-rose-50 text-rose-700 hover:bg-rose-100 rounded text-xs font-semibold">
                                            <i class="fa-solid fa-trash-can mr-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                <i class="fa-solid fa-users-slash text-2xl mb-2 text-slate-300 block"></i>
                                No clients or vendors added yet. Click "+ Add Client / Vendor" above to create your first client or supplier profile.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Create Client / Vendor with Billing Address & Shipping Address -->
    <div x-show="showPartyModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;"
         x-data="{
            pGstin: '',
            pName: '',
            pTradeName: '',
            pPan: '',
            pState: '27',
            pAddr: '',
            pCity: '',
            pPin: '',
            pRegType: 'registered_regular',
            sameAsBilling: true,
            sAddr: '',
            sCity: '',
            sState: '27',
            sPin: '',
            fetchingGstin: false,
            gstinStatus: '',
            gstinMsg: '',
            syncFromGstin() {
                const g = (this.pGstin || '').toUpperCase().trim();
                this.pGstin = g;
                if (g.length >= 2) {
                    const st = g.substring(0, 2);
                    if (/^\d{2}$/.test(st)) {
                        this.pState = st;
                        if (this.sameAsBilling) this.sState = st;
                    }
                }
                if (g.length >= 12) {
                    const pan = g.substring(2, 12);
                    if (/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(pan)) {
                        this.pPan = pan;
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
                        if (d.trade_name) this.pTradeName = d.trade_name;
                        if (d.pan || d.pan_number) this.pPan = d.pan || d.pan_number;
                        if (d.state_code) {
                            this.pState = String(d.state_code).padStart(2, '0');
                            if (this.sameAsBilling) this.sState = this.pState;
                        }
                        if (d.city) {
                            this.pCity = d.city;
                            if (this.sameAsBilling) this.sCity = d.city;
                        }
                        if (d.pincode) {
                            this.pPin = d.pincode;
                            if (this.sameAsBilling) this.sPin = d.pincode;
                        }
                        const addr = d.billing_address || d.address || d.principal_place_address || '';
                        if (addr) {
                            this.pAddr = addr;
                            if (this.sameAsBilling) this.sAddr = addr;
                        }
                        if (d.shipping_address && !this.sameAsBilling) {
                            this.sAddr = d.shipping_address;
                        }
                        if (d.registration_type) {
                            const reg = String(d.registration_type).toLowerCase();
                            if (reg.includes('comp')) this.pRegType = 'registered_composition';
                            else if (reg.includes('sez')) this.pRegType = 'sez';
                            else this.pRegType = 'registered_regular';
                        }
                    } else {
                        this.gstinStatus = 'info';
                        this.gstinMsg = (d && d.message) ? d.message : 'Offline format verified (State & PAN extracted).';
                    }
                })
                .catch(() => {
                    this.fetchingGstin = false;
                    this.gstinStatus = 'info';
                    this.gstinMsg = 'Offline parsed state code ' + this.pState;
                });
            }
         }">
        <div class="bg-white rounded-2xl max-w-4xl w-full p-6 shadow-xl max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold">Add Client / Vendor Profile (With Billing & Shipping Address)</h3>
                <button @click="showPartyModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('parties.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                @csrf
                <div class="md:col-span-3 bg-gradient-to-r from-indigo-50 to-blue-50 p-4 rounded-xl border border-indigo-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-bold uppercase text-indigo-900">
                            15-Digit GSTIN (Auto-Fetch Legal Name & Billing/Shipping Address via API)
                        </label>
                        <button type="button" @click="fetchGstDetails()" :disabled="fetchingGstin || pGstin.length < 15"
                                class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm inline-flex items-center gap-1.5 disabled:opacity-50">
                            <i class="fa-solid" :class="fetchingGstin ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-down'"></i>
                            <span x-text="fetchingGstin ? 'Fetching...' : 'Fetch via GST API'"></span>
                        </button>
                    </div>
                    <input type="text" name="gstin" x-model="pGstin" @input="syncFromGstin()" @blur="if(pGstin.length===15) fetchGstDetails()" maxlength="15" placeholder="e.g. 27AAACR5055K1Z5" class="w-full border rounded-lg px-3 py-2 font-mono uppercase bg-white">
                    <template x-if="gstinMsg">
                        <div class="mt-2 text-xs flex items-center gap-1.5" :class="gstinStatus === 'success' ? 'text-emerald-700 font-bold' : (gstinStatus === 'loading' ? 'text-indigo-600 font-bold' : 'text-slate-600')">
                            <i class="fa-solid" :class="gstinStatus === 'success' ? 'fa-circle-check text-emerald-600' : (gstinStatus === 'loading' ? 'fa-spinner fa-spin text-indigo-600' : 'fa-circle-info text-indigo-600')"></i>
                            <span x-text="gstinMsg"></span>
                        </div>
                    </template>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Party Type *</label>
                    <select name="party_type" class="w-full border rounded-lg px-3 py-2">
                        <option value="client">Client / Customer</option>
                        <option value="vendor">Vendor / Supplier</option>
                        <option value="both">Both (Client & Vendor)</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Client / Vendor Firm Legal Name *</label>
                    <input type="text" name="name" x-model="pName" required placeholder="Firm or Customer Legal Name" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Phone / Mobile *</label>
                    <input type="text" name="phone" required placeholder="Mobile Number" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Email Address</label>
                    <input type="email" name="email" placeholder="client@example.com" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST Registration Type *</label>
                    <select name="gst_registration_type" x-model="pRegType" class="w-full border rounded-lg px-3 py-2">
                        <option value="registered_regular">Registered Regular (B2B)</option>
                        <option value="unregistered">Unregistered / Consumer (B2C)</option>
                        <option value="registered_composition">Composition Dealer</option>
                        <option value="sez">SEZ Unit / Developer</option>
                        <option value="overseas">Overseas Export/Import</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">PAN Number</label>
                    <input type="text" name="pan_number" x-model="pPan" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">FSSAI License No.</label>
                    <input type="text" name="fssai_license" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Credit Period (Days)</label>
                    <input type="number" name="credit_period_days" value="30" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>

                <!-- 1. Client Billing Address Section -->
                <div class="md:col-span-3 bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                    <div class="text-xs font-black uppercase text-slate-800">
                        <i class="fa-solid fa-file-invoice text-indigo-600 mr-1.5"></i>1. Client Billing Address
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Billing Street Address *</label>
                            <input type="text" name="billing_address" x-model="pAddr" placeholder="Building, Street, Area, Landmark" class="w-full border rounded-lg px-3 py-2 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Billing City</label>
                            <input type="text" name="billing_city" x-model="pCity" placeholder="e.g. Mumbai" class="w-full border rounded-lg px-3 py-2 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Billing State Code *</label>
                            <select name="billing_state_code" x-model="pState" class="w-full border rounded-lg px-3 py-2 bg-white">
                                @foreach($states as $code => $name)
                                    <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Billing Pincode</label>
                            <input type="text" name="billing_pincode" x-model="pPin" placeholder="400051" class="w-full border rounded-lg px-3 py-2 font-mono bg-white">
                        </div>
                    </div>
                </div>

                <!-- 2. Client Shipping Address Section -->
                <div class="md:col-span-3 bg-indigo-50/50 p-4 rounded-xl border border-indigo-200 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-black uppercase text-indigo-950">
                            <i class="fa-solid fa-truck-fast text-indigo-600 mr-1.5"></i>2. Client Shipping Address (Delivery / Consignee Address)
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-indigo-800 cursor-pointer">
                            <input type="checkbox" name="same_as_billing" value="1" x-model="sameAsBilling">
                            <span>Shipping Address Same as Billing Address</span>
                        </label>
                    </div>

                    <div x-show="!sameAsBilling" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Shipping / Delivery Street Address</label>
                            <input type="text" name="shipping_address" x-model="sAddr" placeholder="Warehouse / Consignee Delivery Address" class="w-full border rounded-lg px-3 py-2 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Shipping City</label>
                            <input type="text" name="shipping_city" x-model="sCity" placeholder="e.g. Bhiwandi" class="w-full border rounded-lg px-3 py-2 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Shipping State Code</label>
                            <select name="shipping_state_code" x-model="sState" class="w-full border rounded-lg px-3 py-2 bg-white">
                                @foreach($states as $code => $name)
                                    <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Shipping Pincode</label>
                            <input type="text" name="shipping_pincode" x-model="sPin" placeholder="421302" class="w-full border rounded-lg px-3 py-2 font-mono bg-white">
                        </div>
                    </div>
                </div>

                <div class="md:col-span-3 flex justify-end gap-3 pt-4 border-t">
                    <button type="button" @click="showPartyModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white font-semibold rounded-lg">Save Client / Vendor Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
