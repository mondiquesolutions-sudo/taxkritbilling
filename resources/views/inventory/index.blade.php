@extends('layouts.app')
@section('title', 'Inventory Management - Product Groups, Multi-Unit & HSN')

@section('content')
<div class="space-y-6" x-data="{
    showGroupModal: false,
    showUnitModal: false,
    showProductModal: false,
    showEditModal: false,
    editActionUrl: '',
    salesTaxType: '0',
    enteredSalesPrice: 0,
    selectedGstRate: 18,
    editData: {
        id: '',
        name: '',
        product_group_id: '',
        sku: '',
        barcode: '',
        hsn_sac_code: '',
        primary_unit_id: '',
        secondary_unit_id: '',
        conversion_rate: 1,
        purchase_price: 0,
        purchase_tax_inclusive: false,
        sales_price: 0,
        sales_tax_inclusive: '0',
        secondary_unit_sales_price: '',
        tax_preference: 'taxable',
        gst_rate: 18,
        description: ''
    },
    openEdit(p) {
        this.editData = {
            id: p.id,
            name: p.name,
            product_group_id: p.product_group_id,
            sku: p.sku,
            barcode: p.barcode || '',
            hsn_sac_code: p.hsn_sac_code,
            primary_unit_id: p.primary_unit_id,
            secondary_unit_id: p.secondary_unit_id || '',
            conversion_rate: p.conversion_rate || 1,
            purchase_price: parseFloat(p.purchase_price || 0),
            purchase_tax_inclusive: !!p.purchase_tax_inclusive,
            sales_price: p.sales_tax_inclusive
                ? (p.mrp ? parseFloat(p.mrp) : parseFloat((p.sales_price * (1 + (p.gst_rate / 100))).toFixed(2)))
                : parseFloat(p.sales_price || 0),
            sales_tax_inclusive: p.sales_tax_inclusive ? '1' : '0',
            secondary_unit_sales_price: p.secondary_unit_sales_price || '',
            tax_preference: p.tax_preference || 'taxable',
            gst_rate: parseFloat(p.gst_rate || 18),
            description: p.description || ''
        };
        this.editActionUrl = '/inventory/products/' + p.id + '/update';
        this.showEditModal = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Inventory Management (Multi-Unit, HSN & Product Groups)</h1>
            <p class="text-sm text-slate-500">Manage Product Groups, Primary & Secondary Unit Conversions, Purchase Price, Sales Price (With GST / Without GST), HSN/SAC & GST Slabs.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="showUnitModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50 shadow-sm">
                <i class="fa-solid fa-ruler-combined mr-1"></i> + Add Unit (UQC)
            </button>
            <button @click="showGroupModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50 shadow-sm">
                <i class="fa-solid fa-layer-group mr-1"></i> + Add Product Group
            </button>
            <button @click="showProductModal = true" class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-xl hover:bg-indigo-700 shadow-sm">
                <i class="fa-solid fa-plus mr-1"></i> + New Product
            </button>
        </div>
    </div>

    <!-- Product vs Service Inventory Switcher -->
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('inventory.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white shadow-sm inline-flex items-center gap-2">
            <i class="fa-solid fa-boxes-stacked"></i> Product Inventory ({{ $products->count() }})
        </a>
        <a href="{{ route('inventory.services') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 inline-flex items-center gap-2">
            <i class="fa-solid fa-helmet-safety text-amber-600"></i> Service Inventory (SAC) ({{ $serviceCount ?? 0 }})
        </a>
    </div>

    <!-- Product Groups Strip -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        @foreach($groups as $grp)
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <div class="font-bold text-slate-800 text-sm">{{ $grp->name }}</div>
                    <div class="text-xs text-slate-500">Default HSN: {{ $grp->default_hsn_code ?: 'N/A' }} | GST: {{ $grp->default_gst_rate }}%</div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700">{{ $grp->products_count }} Items</span>
            </div>
        @endforeach
    </div>

    <!-- Products Master Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Product & Description</th>
                        <th class="px-4 py-3">Group</th>
                        <th class="px-4 py-3">HSN / GST</th>
                        <th class="px-4 py-3">Multi-Unit Conversion</th>
                        <th class="px-4 py-3 text-right">Purchase Price</th>
                        <th class="px-4 py-3 text-right">Sales Price & Tax</th>
                        <th class="px-4 py-3 text-right">Current Stock</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($products as $prod)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $prod->name }}</div>
                                <div class="text-xs text-slate-500">SKU: <span class="font-mono">{{ $prod->sku }}</span> @if($prod->barcode) | Barcode: <span class="font-mono">{{ $prod->barcode }}</span> @endif — {{ $prod->description }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-700">{{ $prod->group?->name }}</td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-bold text-indigo-700">HSN: {{ $prod->hsn_sac_code }}</div>
                                <div class="text-xs text-slate-500">GST {{ number_format($prod->gst_rate, 1) }}%</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="font-semibold text-slate-800">Primary: {{ $prod->primaryUnit?->short_name }}</span>
                                @if($prod->secondaryUnit)
                                    <div class="text-emerald-700 font-medium">
                                        1 {{ $prod->secondaryUnit->short_name }} = {{ number_format($prod->conversion_rate, 2) }} {{ $prod->primaryUnit?->short_name }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                ₹{{ number_format($prod->purchase_price, 2) }} / {{ $prod->primaryUnit?->short_name }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                @if($prod->sales_tax_inclusive)
                                    <div class="font-bold text-slate-900">₹{{ number_format($prod->mrp ?: ($prod->sales_price * (1 + ($prod->gst_rate / 100))), 2) }}</div>
                                    <span class="inline-block px-1.5 py-0.2 text-[9px] font-black rounded uppercase bg-emerald-100 text-emerald-800 border border-emerald-300">With GST (Incl.)</span>
                                    <div class="text-[10px] text-slate-500">Base: ₹{{ number_format($prod->sales_price, 2) }} / {{ $prod->primaryUnit?->short_name }}</div>
                                @else
                                    <div class="font-bold text-slate-900">₹{{ number_format($prod->sales_price, 2) }}</div>
                                    <span class="inline-block px-1.5 py-0.2 text-[9px] font-black rounded uppercase bg-slate-100 text-slate-600 border border-slate-300">Without GST (Excl.)</span>
                                    <div class="text-[10px] text-emerald-600 font-semibold">+ GST: ₹{{ number_format($prod->sales_price * (1 + ($prod->gst_rate / 100)), 2) }}</div>
                                @endif
                                @if($prod->secondary_unit_sales_price)
                                    <div class="text-[11px] text-slate-500 mt-0.5">Bulk: ₹{{ number_format($prod->secondary_unit_sales_price, 2) }} / {{ $prod->secondaryUnit?->short_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $prod->current_stock <= $prod->reorder_level ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $prod->formattedMultiUnitStock() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button @click="openEdit({{ $prod->toJson() }})" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-semibold border border-slate-300 shadow-sm inline-flex items-center gap-1">
                                    <i class="fa-solid fa-pen-to-square text-[10px] text-indigo-600"></i> Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-slate-400">
                                <i class="fa-solid fa-boxes-stacked text-2xl mb-2 text-slate-300 block"></i>
                                No products in inventory yet. Click "+ New Product" above to add your first product.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 1: ADD PRODUCT (WITH GST OR WITHOUT GST DROPDOWN)               -->
    <!-- ===================================================================== -->
    <div x-show="showProductModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-box text-indigo-600"></i>
                    Add Product (Set Price With GST or Without GST)
                </h3>
                <button @click="showProductModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('inventory.products.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                @csrf
                <input type="hidden" name="item_type" value="product">
                <input type="hidden" name="tax_preference" value="taxable">

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Product Name *</label>
                    <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Product Group *</label>
                    <select name="product_group_id" required class="w-full border rounded-lg px-3 py-2 bg-white">
                        @foreach($groups as $grp)
                            <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">SKU / Item Code *</label>
                    <input type="text" name="sku" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Barcode (EAN/UPC)</label>
                    <input type="text" name="barcode" placeholder="Scan or type barcode" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">HSN / SAC Code (8-Digit) *</label>
                    <input type="text" name="hsn_sac_code" required placeholder="04059020" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST Tax Rate (%) *</label>
                    <select name="gst_rate" x-model.number="selectedGstRate" class="w-full border rounded-lg px-3 py-2 bg-white">
                        @foreach([0, 5, 12, 18, 28] as $rate)
                            <option value="{{ $rate }}" @selected($rate === 18)>GST {{ $rate }}% (CGST {{ $rate/2 }}% + SGST {{ $rate/2 }}%)</option>
                        @endforeach
                    </select>
                </div>

                <!-- Multi-Unit Conversion Box -->
                <div class="md:col-span-3 p-4 rounded-xl bg-indigo-50/70 border border-indigo-100 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">Primary Base Unit *</label>
                        <select name="primary_unit_id" required class="w-full border rounded-lg px-3 py-2 bg-white">
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">Secondary / Bulk Unit (Optional)</label>
                        <select name="secondary_unit_id" class="w-full border rounded-lg px-3 py-2 bg-white">
                            <option value="">-- None --</option>
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">Conversion (1 Secondary = X Primary)</label>
                        <input type="number" step="0.0001" name="conversion_rate" value="12" class="w-full border rounded-lg px-3 py-2 bg-white font-mono">
                    </div>
                </div>

                <!-- PRICING SECTION: Purchase Price + Sales Price With/Without GST Dropdown -->
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Purchase Amount (Per Primary Unit) *</label>
                    <input type="number" step="0.01" name="purchase_price" required class="w-full border rounded-lg px-3 py-2 font-mono" placeholder="0.00">
                </div>

                <!-- Sales Price Tax Type Dropdown Menu -->
                <div class="bg-indigo-50/80 p-3 rounded-xl border border-indigo-200">
                    <label class="block text-xs font-bold uppercase text-indigo-900 mb-1 flex items-center justify-between">
                        <span><i class="fa-solid fa-percent text-indigo-600 mr-1"></i> Sale Price Mode *</span>
                    </label>
                    <select name="sales_tax_inclusive" x-model="salesTaxType" class="w-full border border-indigo-300 rounded-lg px-2.5 py-1.5 bg-white text-xs font-bold text-indigo-950">
                        <option value="0">Without GST (Tax Exclusive)</option>
                        <option value="1">With GST (Tax Inclusive)</option>
                    </select>
                    <p class="text-[10px] text-indigo-700 mt-1" x-text="salesTaxType === '1' ? 'Entered price includes GST; base taxable rate will be calculated automatically.' : 'GST will be added on top of this sales price during billing.'"></p>
                </div>

                <!-- Sales Price Input (Dynamically labeled With/Without GST) -->
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">
                        <span x-text="salesTaxType === '1' ? 'Sales Price (With GST) *' : 'Sales Price (Without GST) *'"></span>
                    </label>
                    <input type="number" step="0.01" name="sales_price" x-model.number="enteredSalesPrice" required class="w-full border rounded-lg px-3 py-2 font-mono font-bold text-slate-900" placeholder="0.00">
                    <div class="mt-1 flex items-center justify-between text-[11px] font-mono px-0.5">
                        <span class="text-slate-500">Net Base: <strong class="text-slate-800" x-text="'₹' + (enteredSalesPrice > 0 ? (salesTaxType === '1' ? (enteredSalesPrice / (1 + (selectedGstRate / 100))).toFixed(2) : parseFloat(enteredSalesPrice).toFixed(2)) : '0.00')"></strong></span>
                        <span class="text-emerald-700">Total (with GST): <strong x-text="'₹' + (enteredSalesPrice > 0 ? (salesTaxType === '1' ? parseFloat(enteredSalesPrice).toFixed(2) : (enteredSalesPrice * (1 + (selectedGstRate / 100))).toFixed(2)) : '0.00')"></strong></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Sales Amount (Per Secondary Unit)</label>
                    <input type="number" step="0.01" name="secondary_unit_sales_price" class="w-full border rounded-lg px-3 py-2 font-mono" placeholder="Optional Bulk Rate">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Opening Stock (Primary Unit)</label>
                    <input type="number" step="0.001" name="opening_stock" value="100" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div class="md:col-span-1">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Product Description</label>
                    <input type="text" name="description" class="w-full border rounded-lg px-3 py-2" placeholder="Specifications / Details">
                </div>

                <div class="md:col-span-3 flex justify-end gap-3 pt-4 border-t">
                    <button type="button" @click="showProductModal = false" class="px-4 py-2 border rounded-lg text-xs font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow">Save Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 2: EDIT PRODUCT MODAL (UPDATE PRICE WITH/WITHOUT GST)           -->
    <!-- ===================================================================== -->
    <div x-show="showEditModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-indigo-600"></i>
                    Edit Product #<span x-text="editData.sku"></span>
                </h3>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="editActionUrl" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                @csrf
                <input type="hidden" name="item_type" value="product">
                <input type="hidden" name="tax_preference" value="taxable">

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Product Name *</label>
                    <input type="text" name="name" x-model="editData.name" required class="w-full border rounded-lg px-3 py-2 font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Product Group *</label>
                    <select name="product_group_id" x-model="editData.product_group_id" required class="w-full border rounded-lg px-3 py-2 bg-white">
                        @foreach($groups as $grp)
                            <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">SKU / Item Code *</label>
                    <input type="text" name="sku" x-model="editData.sku" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Barcode (EAN/UPC)</label>
                    <input type="text" name="barcode" x-model="editData.barcode" placeholder="Barcode" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">HSN / SAC Code *</label>
                    <input type="text" name="hsn_sac_code" x-model="editData.hsn_sac_code" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST Tax Rate (%) *</label>
                    <select name="gst_rate" x-model.number="editData.gst_rate" class="w-full border rounded-lg px-3 py-2 bg-white">
                        @foreach([0, 5, 12, 18, 28] as $rate)
                            <option value="{{ $rate }}">GST {{ $rate }}% (CGST {{ $rate/2 }}% + SGST {{ $rate/2 }}%)</option>
                        @endforeach
                    </select>
                </div>

                <!-- Multi-Unit Conversion Box -->
                <div class="md:col-span-3 p-4 rounded-xl bg-indigo-50/70 border border-indigo-100 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">Primary Base Unit *</label>
                        <select name="primary_unit_id" x-model="editData.primary_unit_id" required class="w-full border rounded-lg px-3 py-2 bg-white">
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">Secondary / Bulk Unit (Optional)</label>
                        <select name="secondary_unit_id" x-model="editData.secondary_unit_id" class="w-full border rounded-lg px-3 py-2 bg-white">
                            <option value="">-- None --</option>
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">Conversion Factor</label>
                        <input type="number" step="0.0001" name="conversion_rate" x-model.number="editData.conversion_rate" class="w-full border rounded-lg px-3 py-2 bg-white font-mono">
                    </div>
                </div>

                <!-- Purchase Amount -->
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Purchase Amount *</label>
                    <input type="number" step="0.01" name="purchase_price" x-model.number="editData.purchase_price" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>

                <!-- EDIT Sales Price Tax Type Dropdown Menu -->
                <div class="bg-indigo-50/80 p-3 rounded-xl border border-indigo-200">
                    <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">
                        <i class="fa-solid fa-percent text-indigo-600 mr-1"></i> Sale Price Mode *
                    </label>
                    <select name="sales_tax_inclusive" x-model="editData.sales_tax_inclusive" class="w-full border border-indigo-300 rounded-lg px-2.5 py-1.5 bg-white text-xs font-bold text-indigo-950">
                        <option value="0">Without GST (Tax Exclusive)</option>
                        <option value="1">With GST (Tax Inclusive)</option>
                    </select>
                    <p class="text-[10px] text-indigo-700 mt-1" x-text="editData.sales_tax_inclusive === '1' ? 'Entered price includes GST; base taxable rate will be calculated automatically.' : 'GST will be added on top of this sales price during billing.'"></p>
                </div>

                <!-- EDIT Sales Price Input -->
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">
                        <span x-text="editData.sales_tax_inclusive === '1' ? 'Sales Price (With GST) *' : 'Sales Price (Without GST) *'"></span>
                    </label>
                    <input type="number" step="0.01" name="sales_price" x-model.number="editData.sales_price" required class="w-full border rounded-lg px-3 py-2 font-mono font-bold text-slate-900">
                    <div class="mt-1 flex items-center justify-between text-[11px] font-mono px-0.5">
                        <span class="text-slate-500">Net Base: <strong class="text-slate-800" x-text="'₹' + (editData.sales_price > 0 ? (editData.sales_tax_inclusive === '1' ? (editData.sales_price / (1 + (editData.gst_rate / 100))).toFixed(2) : parseFloat(editData.sales_price).toFixed(2)) : '0.00')"></strong></span>
                        <span class="text-emerald-700">Total (with GST): <strong x-text="'₹' + (editData.sales_price > 0 ? (editData.sales_tax_inclusive === '1' ? parseFloat(editData.sales_price).toFixed(2) : (editData.sales_price * (1 + (editData.gst_rate / 100))).toFixed(2)) : '0.00')"></strong></span>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Product Description</label>
                    <input type="text" name="description" x-model="editData.description" class="w-full border rounded-lg px-3 py-2">
                </div>

                <div class="md:col-span-3 flex justify-end gap-3 pt-4 border-t">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 border rounded-lg text-xs font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow">Update Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Product Group -->
    <div x-show="showGroupModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold mb-4">Create Product Group</h3>
            <form action="{{ route('inventory.groups.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Group Name *</label>
                    <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Default HSN Code</label>
                    <input type="text" name="default_hsn_code" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Default GST Rate (%)</label>
                    <input type="number" step="0.01" name="default_gst_rate" value="18" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showGroupModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white font-semibold rounded-lg">Save Group</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Unit -->
    <div x-show="showUnitModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold mb-4">Add Measurement Unit (GST UQC)</h3>
            <form action="{{ route('inventory.units.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Unit Name (e.g. Master Carton) *</label>
                    <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Short Code (e.g. CTN) *</label>
                    <input type="text" name="short_name" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST Official UQC Code *</label>
                    <input type="text" name="uqc_code" value="BOX" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showUnitModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white font-semibold rounded-lg">Save Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
