@extends('layouts.app')
@section('title', 'Inventory Management - Product Groups, Multi-Unit & HSN')

@section('content')
<div class="space-y-6" x-data="{ showGroupModal: false, showUnitModal: false, showProductModal: false }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Inventory Management (Multi-Unit, HSN & Product Groups)</h1>
            <p class="text-sm text-slate-500">Manage Product Groups, Primary & Secondary Unit Conversions (e.g., 1 Box = 12 Pcs), Purchase Price, Sales Price, HSN/SAC & GST Slabs.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="showUnitModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50">
                <i class="fa-solid fa-ruler-combined mr-1"></i> + Add Unit (UQC)
            </button>
            <button @click="showGroupModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50">
                <i class="fa-solid fa-layer-group mr-1"></i> + Add Product Group
            </button>
            <button @click="showProductModal = true" class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-xl hover:bg-indigo-700 shadow-sm">
                <i class="fa-solid fa-plus mr-1"></i> + New Multi-Unit Product
            </button>
        </div>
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
                        <th class="px-4 py-3 text-right">Sales Price</th>
                        <th class="px-4 py-3 text-right">Current Stock</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($products as $prod)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $prod->name }}</div>
                                <div class="text-xs text-slate-500">SKU: <span class="font-mono">{{ $prod->sku }}</span> — {{ $prod->description }}</div>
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
                                <div class="font-bold text-slate-900">₹{{ number_format($prod->sales_price, 2) }} / {{ $prod->primaryUnit?->short_name }}</div>
                                @if($prod->secondary_unit_sales_price)
                                    <div class="text-xs text-slate-500">₹{{ number_format($prod->secondary_unit_sales_price, 2) }} / {{ $prod->secondaryUnit?->short_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $prod->current_stock <= $prod->reorder_level ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $prod->formattedMultiUnitStock() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                <i class="fa-solid fa-boxes-stacked text-2xl mb-2 text-slate-300 block"></i>
                                No products in inventory yet. Click "+ New Multi-Unit Product" above to add your first product.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: New Product with Multi-Unit, Purchase Price, Sales Price & HSN -->
    <div x-show="showProductModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold">Add Product (With Multi-Unit, HSN, Purchase & Sales Amount)</h3>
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
                    <select name="product_group_id" required class="w-full border rounded-lg px-3 py-2">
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
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">HSN / SAC Code (8-Digit) *</label>
                    <input type="text" name="hsn_sac_code" required placeholder="04059020" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST Tax Rate (%) *</label>
                    <select name="gst_rate" class="w-full border rounded-lg px-3 py-2">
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

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Purchase Amount (Per Primary Unit) *</label>
                    <input type="number" step="0.01" name="purchase_price" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Sales Amount (Per Primary Unit) *</label>
                    <input type="number" step="0.01" name="sales_price" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Sales Amount (Per Secondary Unit)</label>
                    <input type="number" step="0.01" name="secondary_unit_sales_price" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Opening Stock (Primary Unit)</label>
                    <input type="number" step="0.001" name="opening_stock" value="100" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Product Description & Specifications</label>
                    <input type="text" name="description" class="w-full border rounded-lg px-3 py-2">
                </div>

                <div class="md:col-span-3 flex justify-end gap-3 pt-4 border-t">
                    <button type="button" @click="showProductModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white font-semibold rounded-lg">Save Product</button>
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
