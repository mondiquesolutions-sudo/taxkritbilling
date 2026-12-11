@extends('layouts.app')
@section('title', 'Edit ' . $invoice->document_type_label . ' - ' . $invoice->document_number)

@section('content')
<div class="max-w-5xl mx-auto space-y-6"
     x-data="{
         rows: {{ $invoice->items->map(fn($it) => [
             'product_id' => (string)$it->product_id,
             'unit_id' => (string)$it->unit_id,
             'quantity' => (float)$it->quantity,
             'unit_price' => (float)$it->unit_price,
             'discount_percent' => (float)$it->discount_percent,
             'gst_rate' => (float)$it->gst_rate,
             'description' => (string)($it->description ?? ''),
         ])->toJson() }},
         addRow() {
             this.rows.push({
                 product_id: '{{ $products->first()?->id ?? '' }}',
                 unit_id: '{{ $units->first()?->id ?? '' }}',
                 quantity: 1,
                 unit_price: {{ $products->first()?->sales_price ?? 0 }},
                 discount_percent: 0,
                 gst_rate: {{ $products->first()?->gst_rate ?? 18 }},
                 description: ''
             });
         },
         removeRow(idx) {
             if (this.rows.length > 1) {
                 this.rows.splice(idx, 1);
             }
         }
     }">

    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center gap-3">
            <a href="{{ route('invoices.show', $invoice->id) }}" class="px-3 py-1.5 border rounded-lg text-xs font-semibold hover:bg-slate-50">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to Invoice
            </a>
            <div>
                <h1 class="text-base font-black text-slate-900">Edit {{ $invoice->document_type_label }} #{{ $invoice->document_number }}</h1>
                <p class="text-xs text-slate-500">Update party details, line items, taxes, and shipping.</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('invoices.index', ['type' => $invoice->document_type]) }}" class="px-3 py-2 border rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit" form="editInvoiceForm" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Changes
            </button>
        </div>
    </div>

    <!-- Edit Form -->
    <form id="editInvoiceForm" action="{{ route('invoices.update', $invoice->id) }}" method="POST" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5 text-sm">
        @csrf
        @method('PUT')

        <!-- Row 1: Client, Date, Due Date, POS -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Select Client / Vendor *</label>
                <select name="party_id" required class="w-full border rounded-lg px-3 py-2 bg-white font-medium">
                    @foreach($parties as $p)
                        <option value="{{ $p->id }}" @selected($invoice->party_id === $p->id)>
                            {{ $p->name }} (GSTIN: {{ $p->gstin ?: 'Unregistered' }} - State: {{ $p->billing_state_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Document Date *</label>
                <input type="date" name="document_date" value="{{ $invoice->document_date->format('Y-m-d') }}" required class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Due Date</label>
                <input type="date" name="due_date" value="{{ $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '' }}" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
        </div>

        <!-- Row 2: Place of Supply & Reference -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Place of Supply (GST State) *</label>
                <select name="place_of_supply_state_code" class="w-full border rounded-lg px-3 py-2 bg-white">
                    @foreach($states as $code => $name)
                        <option value="{{ $code }}" @selected($invoice->place_of_supply_state_code === $code)>
                            {{ $code }} - {{ $name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Reference Number</label>
                <input type="text" name="reference_number" value="{{ $invoice->reference_number }}" placeholder="e.g. Ref-9821" class="w-full border rounded-lg px-3 py-2 font-mono text-xs">
            </div>
        </div>

        <!-- PO Number, Transport, E-Way Bill Number, Billing Address & Shipping Address -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">PO Number</label>
                <input type="text" name="po_number" value="{{ $invoice->po_number }}" placeholder="e.g. PO/2026/0891" class="w-full border rounded-lg px-3 py-1.5 font-mono text-xs bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">PO Date</label>
                <input type="date" name="po_date" value="{{ $invoice->po_date ? $invoice->po_date->format('Y-m-d') : '' }}" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Transport Details</label>
                <input type="text" name="transport_details" value="{{ $invoice->transport_details }}" placeholder="e.g. VRL Logistics • MH-04-AB-1234" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">E-Way Bill Number</label>
                <input type="text" name="eway_bill_number" value="{{ $invoice->eway_bill_number }}" placeholder="12-Digit E-Way Bill No." class="w-full border rounded-lg px-3 py-1.5 font-mono text-xs bg-white">
            </div>
            <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Billing Address (Override)</label>
                    <textarea name="billing_address" rows="2" placeholder="Custom Billing Address" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">{{ $invoice->billing_address }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Shipping Address (Override)</label>
                    <textarea name="shipping_address" rows="2" placeholder="Custom Shipping Address" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">{{ $invoice->shipping_address }}</textarea>
                </div>
            </div>
        </div>

        <!-- Dynamic Line Items Table -->
        <div class="border rounded-xl overflow-hidden">
            <div class="bg-slate-100 px-4 py-2.5 flex items-center justify-between border-b">
                <span class="text-xs font-bold uppercase text-slate-700">Line Items & Taxes</span>
                <button type="button" @click="addRow()" class="px-2.5 py-1 bg-white border border-slate-300 hover:bg-slate-50 text-indigo-700 text-xs font-bold rounded-lg shadow-sm">
                    <i class="fa-solid fa-plus mr-1"></i> Add Item Row
                </button>
            </div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 uppercase text-slate-600 border-b">
                    <tr>
                        <th class="p-2.5">Product (HSN)</th>
                        <th class="p-2.5">Unit</th>
                        <th class="p-2.5">Qty</th>
                        <th class="p-2.5">Rate (₹)</th>
                        <th class="p-2.5">Disc (%)</th>
                        <th class="p-2.5">GST (%)</th>
                        <th class="p-2.5 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <template x-for="(row, idx) in rows" :key="idx">
                        <tr>
                            <td class="p-2">
                                <select :name="`items[${idx}][product_id]`" x-model="row.product_id" class="w-full border rounded px-2 py-1.5">
                                    @foreach($products as $prod)
                                        <option value="{{ $prod->id }}">{{ $prod->name }} (HSN: {{ $prod->hsn_sac_code }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-2">
                                <select :name="`items[${idx}][unit_id]`" x-model="row.unit_id" class="w-full border rounded px-2 py-1.5">
                                    @foreach($units as $u)
                                        <option value="{{ $u->id }}">{{ $u->short_name }} ({{ $u->name }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-2">
                                <input type="number" step="0.001" :name="`items[${idx}][quantity]`" x-model="row.quantity" required class="w-24 border rounded px-2 py-1.5 font-mono">
                            </td>
                            <td class="p-2">
                                <input type="number" step="0.01" :name="`items[${idx}][unit_price]`" x-model="row.unit_price" required class="w-28 border rounded px-2 py-1.5 font-mono">
                            </td>
                            <td class="p-2">
                                <input type="number" step="0.01" :name="`items[${idx}][discount_percent]`" x-model="row.discount_percent" class="w-20 border rounded px-2 py-1.5 font-mono">
                            </td>
                            <td class="p-2">
                                <select :name="`items[${idx}][gst_rate]`" x-model="row.gst_rate" class="w-24 border rounded px-2 py-1.5 font-mono">
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="12">12%</option>
                                    <option value="18">18%</option>
                                    <option value="28">28%</option>
                                </select>
                            </td>
                            <td class="p-2 text-center">
                                <button type="button" @click="removeRow(idx)" class="text-rose-500 hover:text-rose-700 p-1" title="Delete Row">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Shipping, Notes & Terms -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Shipping & Freight Charges (₹)</label>
                <input type="number" step="0.01" name="shipping_charges" value="{{ $invoice->shipping_charges }}" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Internal Notes</label>
                <input type="text" name="notes" value="{{ $invoice->notes }}" placeholder="Notes for business staff" class="w-full border rounded-lg px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Terms & Conditions</label>
                <textarea name="terms_and_conditions" rows="2" class="w-full border rounded-lg px-3 py-1.5 text-xs">{{ $invoice->terms_and_conditions }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t">
            <a href="{{ route('invoices.show', $invoice->id) }}" class="px-4 py-2.5 border rounded-xl font-bold text-xs hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-md">
                <i class="fa-solid fa-check mr-1.5"></i> Update {{ $invoice->document_type_label }}
            </button>
        </div>
    </form>
</div>
@endsection
