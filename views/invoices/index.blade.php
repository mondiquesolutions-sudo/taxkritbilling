@extends('layouts.app')
@section('title', 'Invoice & Voucher Management - Sales, Purchase, Return, PO, Quotation')

@section('content')
@php
    $docTabs = [
        'sales_invoice'  => ['label' => 'Sales Invoices', 'icon' => 'fa-file-invoice-dollar', 'color' => 'indigo'],
        'purchase_bill'  => ['label' => 'Purchase Bills', 'icon' => 'fa-cart-flatbed', 'color' => 'sky'],
        'sales_return'   => ['label' => 'Sales Return (Credit Note)', 'icon' => 'fa-rotate-left', 'color' => 'rose'],
        'purchase_return' => ['label' => 'Purchase Return (Debit Note)', 'icon' => 'fa-rotate-right', 'color' => 'orange'],
        'purchase_order' => ['label' => 'Purchase Orders (PO)', 'icon' => 'fa-clipboard-list', 'color' => 'amber'],
        'quotation'      => ['label' => 'Quotations / Estimates', 'icon' => 'fa-file-signature', 'color' => 'teal'],
    ];
@endphp

<div class="space-y-6" x-data="{ showCreateModal: false, rows: [{ product_id: '{{ $products->first()?->id ?? '' }}', unit_id: '{{ $units->first()?->id ?? '' }}', quantity: 1, unit_price: {{ $products->first()?->sales_price ?? 0 }}, discount_percent: 0, gst_rate: {{ $products->first()?->gst_rate ?? 18 }} }] }">

    <!-- Top Document Type Switcher Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            @foreach($docTabs as $tKey => $tMeta)
                <a href="{{ route('invoices.index', ['type' => $tKey]) }}"
                   class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 border transition
                   {{ $docType === $tKey ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <i class="fa-solid {{ $tMeta['icon'] }}"></i>
                    <span>{{ $tMeta['label'] }}</span>
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('business.invoice-settings') }}" class="px-3.5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-palette text-indigo-600 mr-1"></i> Invoice Settings & 7 Themes
            </a>
            <button @click="showCreateModal = true" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-plus mr-1.5"></i> Create {{ $docTabs[$docType]['label'] ?? 'Document' }} ({{ $nextNumber }})
            </button>
        </div>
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

    {{-- ===== SALES & QUOTATION: WhatsApp Customer Dispatch Strip ===== --}}
    @if(in_array($docType, ['sales_invoice', 'quotation']))
    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2.5">
            <i class="fa-brands fa-whatsapp text-emerald-600 text-xl"></i>
            <div>
                <strong class="text-emerald-900">Instant Customer Dispatch via WhatsApp & PDF:</strong>
                <span class="text-emerald-700 ml-1">Click the <strong class="text-emerald-800">Send</strong> or <strong class="text-rose-700">PDF</strong> buttons on any row below to instantly dispatch invoices with bank/UPI details to customer WhatsApp or download 1-page A4 PDF.</span>
            </div>
        </div>
        <a href="{{ route('business.invoice-settings') }}" class="text-emerald-800 font-semibold hover:underline">Customize WhatsApp Message & Themes →</a>
    </div>
    @endif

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
                                <a href="{{ route('invoices.show', $inv->id) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                    {{ $inv->document_number }}
                                </a>
                                <div class="text-xs text-slate-500">{{ $inv->document_date->format('d M Y') }}</div>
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
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">₹{{ number_format($inv->grand_total, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold {{ $inv->balance_due > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                ₹{{ number_format($inv->balance_due, 2) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                    {{ $inv->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($inv->payment_status === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                    {{ strtoupper($inv->payment_status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                <a href="{{ route('invoices.show', $inv->id) }}" class="px-2.5 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-semibold hover:bg-indigo-100 inline-flex items-center gap-1" title="Print & PDF Preview">
                                    <i class="fa-solid fa-print"></i> <span>Print</span>
                                </a>
                                <a href="{{ route('invoices.pdf', $inv->id) }}" target="_blank" class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-lg text-xs font-semibold hover:bg-rose-100 inline-flex items-center gap-1" title="Save PDF">
                                    <i class="fa-solid fa-file-pdf"></i> <span>PDF</span>
                                </a>
                                @if(in_array($inv->document_type, ['sales_invoice', 'quotation']))
                                <a href="{{ route('invoices.show', $inv->id) }}#send-panel" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold hover:bg-emerald-100 inline-flex items-center gap-1" title="Send to Customer">
                                    <i class="fa-brands fa-whatsapp"></i> <span>Send</span>
                                </a>
                                @endif
                                <a href="{{ route('invoices.edit', $inv->id) }}" class="px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg text-xs font-semibold hover:bg-amber-100 inline-flex items-center gap-1" title="Edit Document">
                                    <i class="fa-solid fa-pen-to-square"></i> <span>Edit</span>
                                </a>
                                <form action="{{ route('invoices.destroy', $inv->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete {{ $inv->document_type_label }} #{{ $inv->document_number }}?\n\nWarning: Inventory stock and ledger entries will be completely reversed.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-lg text-xs font-semibold hover:bg-rose-100 inline-flex items-center gap-1" title="Delete Document">
                                        <i class="fa-solid fa-trash-can"></i> <span>Delete</span>
                                    </button>
                                </form>
                                @if(in_array($inv->document_type, ['quotation', 'purchase_order']) && $inv->document_status !== 'converted')
                                    <form action="{{ route('invoices.convert', $inv->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button class="px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold hover:bg-emerald-100 inline-flex items-center gap-1" title="Convert to {{ $inv->document_type === 'quotation' ? 'Sales Invoice' : 'Purchase Bill' }}">
                                            <i class="fa-solid fa-share-from-square"></i> <span>Convert</span>
                                        </button>
                                    </form>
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
                        <select name="party_id" required class="w-full border rounded-lg px-3 py-2">
                            @forelse($parties as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (GSTIN: {{ $p->gstin ?: 'Unreg' }} - State: {{ $p->billing_state_code }})</option>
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
                        <select name="place_of_supply_state_code" class="w-full border rounded-lg px-3 py-2">
                            @foreach($states as $code => $name)
                                <option value="{{ $code }}" @selected($business->state_code === $code)>{{ $code }} - {{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- PO Number, Transport, E-Way Bill Number, Billing Address & Shipping Address -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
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
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Billing Address (Leave blank to use Client's Billing Address)</label>
                            <input type="text" name="billing_address" placeholder="Auto-filled from Client Profile Billing Address if left empty" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Shipping Address (Leave blank to use Client's Shipping Address)</label>
                            <input type="text" name="shipping_address" placeholder="Auto-filled from Client Profile Shipping Address if left empty" class="w-full border rounded-lg px-3 py-1.5 text-xs bg-white">
                        </div>
                    </div>
                </div>

                <!-- Dynamic Line Items Table -->
                <div class="border rounded-xl overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 uppercase text-slate-600">
                            <tr>
                                <th class="p-2.5">Product (HSN)</th>
                                <th class="p-2.5">Unit (Multi-Unit)</th>
                                <th class="p-2.5">Qty</th>
                                <th class="p-2.5">Rate (₹)</th>
                                <th class="p-2.5">Disc (%)</th>
                                <th class="p-2.5">GST (%)</th>
                                <th class="p-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <tr>
                                    <td class="p-2">
                                        <select :name="`items[${idx}][product_id]`" x-model="row.product_id" class="w-full border rounded px-2 py-1.5">
                                            @forelse($products as $prod)
                                                <option value="{{ $prod->id }}">{{ $prod->name }} (HSN: {{ $prod->hsn_sac_code }})</option>
                                            @empty
                                                <option value="">-- No products in inventory yet --</option>
                                            @endforelse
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
                                            @foreach([0, 5, 12, 18, 28] as $r)
                                                <option value="{{ $r }}">{{ $r }}%</option>
                                            @endforeach
                                        </select>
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
                    <div class="p-2.5 bg-slate-50 border-t">
                        <button type="button" @click="rows.push({ product_id: '{{ $products->first()?->id }}', unit_id: '{{ $units->first()?->id }}', quantity: 1, unit_price: 1000, discount_percent: 0, gst_rate: 18 })"
                                class="px-3 py-1 bg-white border rounded text-xs font-semibold text-indigo-600 hover:bg-indigo-50">
                            + Add Line Item
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Shipping / Freight Charges (₹)</label>
                        <input type="number" step="0.01" name="shipping_charges" value="0" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Instant Payment Received (₹)</label>
                        <input type="number" step="0.01" name="initial_payment_amount" value="0" class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Payment Mode / Gateway</label>
                        <select name="payment_mode" class="w-full border rounded-lg px-3 py-2">
                            <option value="bhim_upi">BHIM UPI (Scan & Pay)</option>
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
</div>
@endsection
