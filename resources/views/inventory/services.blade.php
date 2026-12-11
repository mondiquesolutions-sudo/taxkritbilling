@extends('layouts.app')
@section('title', 'Service Inventory (SAC & Billing Units) — TaxKrit GST ERP')

@section('content')
<div class="space-y-6" x-data="{
    showUnitModal: false,
    showGroupModal: false,
    showServiceModal: false,
    showEditModal: false,
    editActionUrl: '',
    salesTaxType: '0',
    editData: {
        id: '',
        name: '',
        product_group_id: '',
        sku: '',
        hsn_sac_code: '998519',
        primary_unit_id: '',
        purchase_price: 0,
        sales_price: 0,
        sales_tax_inclusive: '0',
        tax_preference: 'taxable',
        gst_rate: 18,
        description: ''
    },
    openEdit(s) {
        this.editData = {
            id: s.id,
            name: s.name,
            product_group_id: s.product_group_id,
            sku: s.sku,
            hsn_sac_code: s.hsn_sac_code || '998519',
            primary_unit_id: s.primary_unit_id,
            purchase_price: parseFloat(s.purchase_price || 0),
            sales_price: s.sales_tax_inclusive
                ? (s.mrp ? parseFloat(s.mrp) : parseFloat((s.sales_price * (1 + (s.gst_rate / 100))).toFixed(2)))
                : parseFloat(s.sales_price || 0),
            sales_tax_inclusive: s.sales_tax_inclusive ? '1' : '0',
            tax_preference: s.tax_preference || 'taxable',
            gst_rate: parseFloat(s.gst_rate || 18),
            description: s.description || ''
        };
        this.editActionUrl = '/inventory/products/' + s.id + '/update';
        this.showEditModal = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Service Inventory (SAC, Manpower &amp; Printing Services)</h1>
            <p class="text-sm text-slate-500">Manage non-stock services separately from physical products — with SAC codes, Per-Day/Hour/Month/Page/Book billing units, and GST slabs.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="showUnitModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50 shadow-sm">
                <i class="fa-solid fa-ruler-combined mr-1"></i> + Add Billing Unit
            </button>
            <button @click="showGroupModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50 shadow-sm">
                <i class="fa-solid fa-layer-group mr-1"></i> + Add Service Group
            </button>
            <button @click="showServiceModal = true" class="px-4 py-2 bg-amber-600 text-white text-xs font-semibold rounded-xl hover:bg-amber-700 shadow-sm">
                <i class="fa-solid fa-plus mr-1"></i> + New Service (SAC)
            </button>
        </div>
    </div>

    <!-- Product vs Service Inventory Switcher -->
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('inventory.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 inline-flex items-center gap-2">
            <i class="fa-solid fa-boxes-stacked text-cyan-600"></i> Product Inventory ({{ $productCount ?? 0 }})
        </a>
        <a href="{{ route('inventory.services') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white shadow-sm inline-flex items-center gap-2">
            <i class="fa-solid fa-helmet-safety text-amber-400"></i> Service Inventory (SAC) ({{ $services->count() }})
        </a>
    </div>

    <!-- Services Master Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Service Name &amp; Code</th>
                        <th class="px-4 py-3">Group / Category</th>
                        <th class="px-4 py-3">SAC Code</th>
                        <th class="px-4 py-3">Billing Unit</th>
                        <th class="px-4 py-3 text-right">Cost Rate</th>
                        <th class="px-4 py-3 text-right">Service Rate</th>
                        <th class="px-4 py-3 text-center">GST %</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($services as $svc)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $svc->name }}</div>
                                <div class="text-xs text-slate-400 font-mono">Code: {{ $svc->sku }}</div>
                                @if($svc->description)
                                    <div class="text-[11px] text-slate-500 truncate max-w-xs">{{ $svc->description }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-700">{{ $svc->group?->name ?? 'Services' }}</td>
                            <td class="px-4 py-3 font-mono text-xs font-bold text-indigo-700">{{ $svc->hsn_sac_code ?: '998519' }}</td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-bold">
                                    {{ $svc->primaryUnit?->short_name ?? 'DAY' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">₹{{ number_format((float) $svc->purchase_price, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format((float) $svc->sales_price, 2) }}
                                @if($svc->sales_tax_inclusive)
                                    <div class="text-[10px] text-emerald-700 font-normal">Incl. GST (MRP: ₹{{ number_format((float) $svc->mrp, 2) }})</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-xs font-bold">{{ $svc->gst_rate }}%</td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" @click='openEdit(@json($svc))'
                                        class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-xs font-bold">
                                    <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-slate-400">
                                <i class="fa-solid fa-helmet-safety text-3xl mb-2 text-slate-300 block"></i>
                                No services added yet. Click <strong>+ New Service (SAC)</strong> above to add your first service item.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Create Service -->
    <div x-show="showServiceModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold text-slate-900">Add New Service (SAC)</h3>
                <button @click="showServiceModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('inventory.products.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <input type="hidden" name="item_type" value="service">
                <input type="hidden" name="opening_stock" value="0">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Manpower Supply / Book Printing" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Group *</label>
                        <select name="product_group_id" required class="w-full border rounded-lg px-3 py-2">
                            @foreach($groups as $grp)
                                <option value="{{ $grp->id }}" @selected(str_contains(strtolower($grp->name), 'service'))>{{ $grp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Code / SKU</label>
                        <input type="text" name="sku" placeholder="Auto-generated if blank" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">SAC Code *</label>
                        <input type="text" name="hsn_sac_code" value="998519" required class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Billing Unit *</label>
                        <select name="primary_unit_id" required class="w-full border rounded-lg px-3 py-2">
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST Rate (%) *</label>
                        <select name="gst_rate" required class="w-full border rounded-lg px-3 py-2">
                            @foreach([0, 5, 12, 18, 28] as $rate)
                                <option value="{{ $rate }}" @selected($rate === 18)>{{ $rate }}% GST</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Cost Rate (₹)</label>
                        <input type="number" step="0.01" min="0" name="purchase_price" value="0" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Rate (₹) *</label>
                        <input type="number" step="0.01" min="0" name="sales_price" required placeholder="e.g. 800" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Rate Tax Type</label>
                        <select name="sales_tax_inclusive" x-model="salesTaxType" class="w-full border rounded-lg px-3 py-2">
                            <option value="0">Without GST (Tax Exclusive)</option>
                            <option value="1">With GST (Tax Inclusive)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Tax Preference</label>
                        <select name="tax_preference" class="w-full border rounded-lg px-3 py-2">
                            <option value="taxable">Taxable</option>
                            <option value="exempt">Exempt</option>
                            <option value="nil_rated">Nil Rated</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Description / Scope</label>
                    <input type="text" name="description" placeholder="Optional default description on invoice" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" @click="showServiceModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg">Save Service</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Service -->
    <div x-show="showEditModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold text-slate-900">Edit Service (SAC)</h3>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="editActionUrl" method="POST" class="space-y-4 text-sm">
                @csrf
                <input type="hidden" name="item_type" value="service">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Name *</label>
                        <input type="text" name="name" x-model="editData.name" required class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Group *</label>
                        <select name="product_group_id" x-model="editData.product_group_id" required class="w-full border rounded-lg px-3 py-2">
                            @foreach($groups as $grp)
                                <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Code / SKU *</label>
                        <input type="text" name="sku" x-model="editData.sku" required class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">SAC Code *</label>
                        <input type="text" name="hsn_sac_code" x-model="editData.hsn_sac_code" required class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Billing Unit *</label>
                        <select name="primary_unit_id" x-model="editData.primary_unit_id" required class="w-full border rounded-lg px-3 py-2">
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST Rate (%) *</label>
                        <select name="gst_rate" x-model="editData.gst_rate" required class="w-full border rounded-lg px-3 py-2">
                            @foreach([0, 5, 12, 18, 28] as $rate)
                                <option value="{{ $rate }}">{{ $rate }}% GST</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Cost Rate (₹)</label>
                        <input type="number" step="0.01" min="0" name="purchase_price" x-model="editData.purchase_price" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Rate (₹) *</label>
                        <input type="number" step="0.01" min="0" name="sales_price" x-model="editData.sales_price" required class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Rate Tax Type</label>
                        <select name="sales_tax_inclusive" x-model="editData.sales_tax_inclusive" class="w-full border rounded-lg px-3 py-2">
                            <option value="0">Without GST (Tax Exclusive)</option>
                            <option value="1">With GST (Tax Inclusive)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Tax Preference</label>
                        <select name="tax_preference" x-model="editData.tax_preference" class="w-full border rounded-lg px-3 py-2">
                            <option value="taxable">Taxable</option>
                            <option value="exempt">Exempt</option>
                            <option value="nil_rated">Nil Rated</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Description</label>
                    <input type="text" name="description" x-model="editData.description" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg">Update Service</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Unit -->
    <div x-show="showUnitModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold mb-4">Add Billing Unit (UQC)</h3>
            <form action="{{ route('inventory.units.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <input type="text" name="name" required placeholder="Unit Name (e.g. Per Visit / Per Project)" class="w-full border rounded-lg px-3 py-2">
                <input type="text" name="short_name" required placeholder="Short Code (e.g. VISIT)" class="w-full border rounded-lg px-3 py-2 uppercase">
                <input type="text" name="uqc_code" placeholder="GST UQC (e.g. OTH)" class="w-full border rounded-lg px-3 py-2 uppercase">
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showUnitModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white font-semibold rounded-lg">Save Unit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Service Group -->
    <div x-show="showGroupModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold mb-4">Add Service Group</h3>
            <form action="{{ route('inventory.groups.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <input type="text" name="name" required placeholder="Group Name (e.g. IT &amp; Consulting)" class="w-full border rounded-lg px-3 py-2">
                <input type="text" name="default_hsn_code" placeholder="Default SAC Code (e.g. 998314)" class="w-full border rounded-lg px-3 py-2 font-mono">
                <input type="number" step="0.01" name="default_gst_rate" value="18" required class="w-full border rounded-lg px-3 py-2">
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showGroupModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white font-semibold rounded-lg">Save Group</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
