@extends('layouts.app')
@section('title', $invoice->document_type_label . ' - ' . $invoice->document_number)

@section('content')
@php
    $activeTheme = $invoiceSettings['theme'] ?? ($business->invoice_theme ?: 'theme_1_gst_corporate');
    $primaryColor = $invoiceSettings['primary_color'] ?? '#1e3a8a';
    $accentColor  = $invoiceSettings['accent_color'] ?? '#0f172a';
    $paperSize    = $invoiceSettings['paper_size'] ?? 'A4';
    $selectedBank = $invoice->bankAccount ?? ($business->bankAccounts ? $business->bankAccounts()->where('is_default', true)->first() ?? $business->bankAccounts()->first() : null);

    $branch = $invoice->branch;
    $sellerName = $business->business_name;
    $branchSubtitle = ($branch && !$branch->is_head_office) ? $branch->branch_name : null;
    $sellerAddress = $branch?->address_line1 ?: $business->address_line1;
    $sellerCity = $branch?->city ?: $business->city;
    $sellerStateName = $branch?->state_name ?: $business->state_name;
    $sellerStateCode = $branch?->state_code ?: $business->state_code;
    $sellerPincode = $branch?->pincode ?: $business->pincode;
    $sellerGstin = $branch?->gstin ?: $business->gstin;
    $sellerPhone = $branch?->phone ?: $business->phone;
    $sellerEmail = $branch?->email ?: $business->email;

    $bankDetails  = [
        'account_name'   => $selectedBank?->account_name ?: ($business->bank_account_name ?: $business->business_name),
        'account_number' => $selectedBank?->account_number ?: ($business->bank_account_number ?: 'N/A'),
        'ifsc_code'      => $selectedBank?->ifsc_code ?: ($business->bank_ifsc_code ?: 'N/A'),
        'branch'         => $selectedBank?->branch ?: ($business->bank_branch ?: 'N/A'),
        'bank_name'      => $selectedBank?->bank_name ?: ($business->bank_name ?: 'Bank'),
        'upi_id'         => $selectedBank?->upi_id ?: ($business->upi_id ?? ''),
    ];
    $upiVpa = $bankDetails['upi_id'];
    $hsnGroups = $invoice->items->groupBy('hsn_sac_code');
@endphp

<!-- Custom Print Stylesheet for 1-Page Layout Guarantee -->
<style>
@media print {
    @page {
        size: A4 portrait;
        margin: 5mm;
    }
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        font-size: 9pt !important;
        line-height: 1.25 !important;
        color: #0f172a !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        width: 100% !important;
        height: 100% !important;
    }
    .no-print, nav, header, aside, .sidebar, footer {
        display: none !important;
    }
    main {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
    }
    .invoice-container-wrapper {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .invoice-sheet {
        border: 1.5px solid #475569 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        padding: 5mm !important;
        margin: 0 auto !important;
        width: 100% !important;
        max-width: 100% !important;
        min-height: 285mm !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .print-grid-2 {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 6px !important;
    }
    .print-grid-3 {
        display: grid !important;
        grid-template-columns: 1fr 1fr 1fr !important;
        gap: 4px !important;
    }
    .print-table th, .print-table td {
        padding: 2px 4px !important;
        font-size: 8.2pt !important;
        line-height: 1.18 !important;
    }
    .print-text-xs {
        font-size: 7.5pt !important;
        line-height: 1.12 !important;
    }
    .print-text-sm {
        font-size: 8.5pt !important;
    }
    .avoid-page-break {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>

@if(request()->has('print'))
<script>
    window.addEventListener('load', function() {
        setTimeout(function() {
            window.print();
        }, 350);
    });
</script>
@endif

<div class="max-w-5xl mx-auto space-y-5 invoice-container-wrapper">

    <!-- Top Control Bar: Back, Edit, Delete, Theme Switcher & Print (Hidden on Print) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3 no-print">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('invoices.index', ['type' => $invoice->document_type]) }}" class="px-3 py-1.5 border rounded-lg text-xs font-semibold hover:bg-slate-50">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Back
                </a>
                <span class="font-black text-slate-900 text-sm">{{ $invoice->document_type_label }} #{{ $invoice->document_number }}</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $invoiceThemes[$activeTheme]['name'] ?? 'Theme 1' }} (1-Page A4)
                </span>
                @if($invoice->parent_invoice_id && $invoice->parentInvoice)
                    <a href="{{ route('invoices.show', $invoice->parent_invoice_id) }}" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100">
                        <i class="fa-solid fa-link mr-1"></i> From {{ $invoice->parentInvoice->document_type_label }} #{{ $invoice->parentInvoice->document_number }}
                    </a>
                @endif
                @if($invoice->document_status === 'converted')
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="fa-solid fa-check-double mr-1"></i> Converted
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($invoice->document_type === 'proforma_invoice' && $invoice->document_status !== 'converted')
                    <form action="{{ route('invoices.convert', $invoice->id) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="target_type" value="sales_invoice">
                        <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow inline-flex items-center gap-1.5" title="1-Click Convert Proforma to Sales Invoice">
                            <i class="fa-solid fa-bolt text-amber-300"></i> 1-Click Convert to Sales Invoice
                        </button>
                    </form>
                @elseif($invoice->document_type === 'quotation' && $invoice->document_status !== 'converted')
                    <form action="{{ route('invoices.convert', $invoice->id) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="target_type" value="proforma_invoice">
                        <button type="submit" class="px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-black rounded-xl shadow inline-flex items-center gap-1.5" title="Convert Quotation to Proforma Invoice">
                            <i class="fa-solid fa-file-lines"></i> Convert to Proforma
                        </button>
                    </form>
                    <form action="{{ route('invoices.convert', $invoice->id) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="target_type" value="sales_invoice">
                        <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow inline-flex items-center gap-1.5" title="Convert Quotation directly to Sales Invoice">
                            <i class="fa-solid fa-file-invoice-dollar"></i> Convert to Sales Invoice
                        </button>
                    </form>
                @endif
                <!-- Edit Button -->
                <a href="{{ route('invoices.edit', $invoice->id) }}" class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow inline-flex items-center gap-1.5" title="Edit Document">
                    <i class="fa-solid fa-pen-to-square"></i> Edit
                </a>

                <!-- Delete Button -->
                <form action="{{ route('invoices.destroy', $invoice->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete {{ $invoice->document_type_label }} #{{ $invoice->document_number }}?\n\nWarning: Inventory stock and ledger accounting entries will be automatically reversed.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow inline-flex items-center gap-1.5" title="Delete Document">
                        <i class="fa-solid fa-trash-can"></i> Delete
                    </button>
                </form>

                <!-- Invoice Settings -->
                <a href="{{ route('business.invoice-settings') }}" class="px-3 py-2 border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-bold rounded-xl hover:bg-indigo-100">
                    <i class="fa-solid fa-sliders mr-1"></i> Settings
                </a>

                <!-- Print / PDF Button -->
                <button onclick="window.print()" class="px-4 py-2 bg-slate-900 text-white text-xs font-black rounded-xl hover:bg-slate-800 shadow inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-print"></i> Print / 1-Page PDF
                </button>

                <!-- Download PDF Button (Server-side DomPDF) -->
                <a href="{{ route('invoices.pdf', $invoice->id) }}" target="_blank"
                   class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl shadow inline-flex items-center gap-1.5" title="Download PDF">
                    <i class="fa-solid fa-file-pdf"></i> Save PDF
                </a>

                <!-- Send to Customer Button (WhatsApp & Email) -->
                <a href="#send-panel"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow inline-flex items-center gap-1.5" title="Send to Customer via WhatsApp / Email">
                    <i class="fa-brands fa-whatsapp text-sm"></i> Send to Customer
                </a>
            </div>
        </div>

        <!-- 7-Theme Instant Switcher Strip -->
        <div class="pt-2.5 border-t flex flex-wrap items-center gap-1.5 text-[11px]">
            <span class="font-bold text-slate-500 mr-1"><i class="fa-solid fa-palette text-indigo-600 mr-1"></i>Switch Theme:</span>
            @foreach($invoiceThemes as $tKey => $tMeta)
                <a href="{{ route('invoices.show', ['invoice' => $invoice->id, 'theme' => $tKey, 'save_default' => 1]) }}"
                   class="px-2.5 py-1 rounded-lg font-bold border transition {{ $activeTheme === $tKey ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                    {{ explode(':', $tMeta['name'])[0] }}: {{ trim(explode(':', $tMeta['name'])[1] ?? '') }}
                </a>
            @endforeach
        </div>

        <!-- Multi-Bank Switcher Strip -->
        <div class="pt-2.5 border-t flex flex-wrap items-center justify-between gap-2 text-[12px]">
            <form action="{{ route('invoices.switch-bank', $invoice->id) }}" method="POST" class="flex flex-wrap items-center gap-2">
                @csrf
                <span class="font-bold text-slate-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-building-columns text-emerald-600"></i> Bank on this Invoice:
                </span>
                <select name="bank_account_id" onchange="this.form.submit()" class="text-xs font-semibold border border-slate-300 rounded-lg px-2.5 py-1 bg-white shadow-sm focus:ring-2 focus:ring-emerald-500">
                    <option value="" {{ !$invoice->bank_account_id ? 'selected' : '' }}>
                        Default Business Bank ({{ $business->bank_name ?: 'Primary' }})
                    </option>
                    @if(isset($bankAccounts))
                        @foreach($bankAccounts as $ac)
                            <option value="{{ $ac->id }}" {{ $invoice->bank_account_id == $ac->id ? 'selected' : '' }}>
                                {{ $ac->bank_name }} - {{ $ac->account_number }} ({{ $ac->account_name }}){{ $ac->is_default ? ' [Default]' : '' }}
                            </option>
                        @endforeach
                    @endif
                </select>
                <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] rounded-lg shadow-sm">
                    <i class="fa-solid fa-repeat mr-1"></i> Switch Bank
                </button>
            </form>
            <div class="flex items-center gap-2">
                <a href="{{ route('business.profile') }}#bank-accounts-section" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 underline">
                    + Manage / Add Multi-Banks
                </a>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- PRINTABLE TAX INVOICE SHEET (1-PAGE A4 GUARANTEE FOR ALL 7 THEMES)   -->
    <!-- ===================================================================== -->
    <div class="bg-white mx-auto shadow-sm overflow-hidden invoice-sheet rounded-2xl border border-slate-300 p-6 avoid-page-break
        {{ in_array($paperSize, ['Thermal_80mm', 'Thermal_58mm']) || $activeTheme === 'theme_5_retail_thermal_pos' ? 'max-w-md border-2 border-dashed border-slate-400 p-4 font-mono' : '' }}
        {{ $activeTheme === 'theme_3_tally_classic' ? 'border-2 border-slate-900 rounded-none' : '' }}">

        <!-- Top Header & Banner (Theme Adaptive) -->
        @if($activeTheme === 'theme_2_vyapar_modern')
            <div class="-mx-6 -mt-6 mb-4 px-6 py-4 text-white flex flex-wrap justify-between items-center gap-3"
                 style="background: linear-gradient(90deg, {{ $primaryColor }}, {{ $accentColor }});">
                <div class="flex items-center gap-3">
                    @if(($invoiceSettings['show_logo'] ?? true) && $business->logo_path)
                        <img src="{{ asset('storage/' . $business->logo_path) }}" alt="Logo" class="w-14 h-14 object-contain bg-white rounded-xl p-1">
                    @elseif($invoiceSettings['show_logo'] ?? true)
                        <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="w-14 h-14 object-contain bg-white rounded-xl p-1 shadow">
                    @endif
                    <div>
                        <div class="text-[9px] uppercase tracking-widest opacity-80 font-bold">{{ $invoiceSettings['copy_label'] ?? 'ORIGINAL FOR RECIPIENT' }}</div>
                        <h1 class="text-xl font-black uppercase">{{ $sellerName }}</h1>
                        @if($branchSubtitle)
                            <div class="text-xs font-bold text-amber-200"><i class="fa-solid fa-store mr-1"></i> {{ $branchSubtitle }}</div>
                        @endif
                        <p class="text-[11px] opacity-90">{{ $sellerAddress }}, {{ $sellerCity }}, {{ $sellerStateName }} - {{ $sellerPincode }}</p>
                        <p class="text-[11px] opacity-90">GSTIN: <strong class="font-mono">{{ $sellerGstin ?: 'N/A' }}</strong> | Phone: {{ $sellerPhone }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="px-2.5 py-0.5 bg-white/20 rounded text-xs font-black uppercase">{{ $invoice->document_type_label }}</div>
                    <div class="text-base font-mono font-black mt-0.5">#{{ $invoice->document_number }}</div>
                    <div class="text-[11px] opacity-90">Date: {{ $invoice->document_date->format('d-M-Y') }}</div>
                </div>
            </div>
        @elseif($activeTheme === 'theme_6_royal_exporter')
            <div class="-mx-6 -mt-6 mb-4 px-6 py-4 text-white border-b-4 border-amber-400"
                 style="background: linear-gradient(135deg, #451a03, #b45309);">
                <div class="flex flex-wrap justify-between items-start gap-3">
                    <div class="flex items-start gap-3">
                        @if(($invoiceSettings['show_logo'] ?? true) && $business->logo_path)
                            <img src="{{ asset('storage/' . $business->logo_path) }}" alt="Logo" class="w-14 h-14 object-contain bg-white rounded-xl p-1 border border-amber-300 shadow">
                        @elseif($invoiceSettings['show_logo'] ?? true)
                            <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="w-14 h-14 object-contain bg-white rounded-xl p-1 border border-amber-300 shadow">
                        @endif
                        <div>
                            <span class="px-2 py-0.5 bg-amber-400 text-slate-950 text-[9px] font-black uppercase rounded">EXPORT & STATUTORY TAX INVOICE • {{ $invoiceSettings['copy_label'] ?? 'ORIGINAL' }}</span>
                            <h1 class="text-xl font-black uppercase mt-1">{{ $sellerName }}</h1>
                            @if($branchSubtitle)
                                <div class="text-xs font-bold text-amber-300"><i class="fa-solid fa-store mr-1"></i> {{ $branchSubtitle }}</div>
                            @endif
                            <p class="text-[11px] text-amber-100">{{ $sellerAddress }}, {{ $sellerCity }}, {{ $sellerStateName }} - {{ $sellerPincode }}</p>
                        </div>
                    </div>
                    <div class="text-right bg-black/30 p-2 rounded-lg border border-amber-400/40">
                        <div class="text-xs uppercase font-bold text-amber-300">{{ $invoice->document_type_label }}</div>
                        <div class="text-base font-mono font-black">#{{ $invoice->document_number }}</div>
                        <div class="text-[11px] text-amber-200">Date: {{ $invoice->document_date->format('d-M-Y') }}</div>
                    </div>
                </div>
            </div>
        @elseif($activeTheme === 'theme_7_colorful_gradient')
            <div class="-mx-6 -mt-6 mb-4 px-6 py-4 text-white"
                 style="background: linear-gradient(135deg, {{ $primaryColor }}, {{ $accentColor }});">
                <div class="flex flex-wrap justify-between items-center gap-3">
                    <div class="flex items-center gap-3">
                        @if(($invoiceSettings['show_logo'] ?? true) && $business->logo_path)
                            <img src="{{ asset('storage/' . $business->logo_path) }}" alt="Logo" class="w-14 h-14 object-contain bg-white rounded-xl p-1 shadow">
                        @elseif($invoiceSettings['show_logo'] ?? true)
                            <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="w-14 h-14 object-contain bg-white rounded-xl p-1 shadow">
                        @endif
                        <div>
                            <span class="text-[9px] font-bold uppercase tracking-widest bg-white/20 px-2 py-0.5 rounded-full">{{ $invoiceSettings['copy_label'] ?? 'ORIGINAL FOR RECIPIENT' }}</span>
                            <h1 class="text-xl font-black mt-0.5">{{ $sellerName }}</h1>
                            @if($branchSubtitle)
                                <div class="text-xs font-bold text-emerald-200"><i class="fa-solid fa-store mr-1"></i> {{ $branchSubtitle }}</div>
                            @endif
                            <p class="text-[11px] opacity-90">{{ $sellerAddress }}, {{ $sellerCity }}, {{ $sellerStateName }} - {{ $sellerPincode }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-lg font-black uppercase">{{ $invoice->document_type_label }}</div>
                        <div class="font-mono text-xs font-bold">No: {{ $invoice->document_number }} • {{ $invoice->document_date->format('d M Y') }}</div>
                    </div>
                </div>
            </div>
        @else
            <!-- Standard Compact Corporate / Tally / Executive Header -->
            <div class="flex flex-row justify-between items-start pb-3 mb-3 gap-3"
                 style="border-bottom: 2px solid {{ $primaryColor }};">
                <div class="flex items-start gap-3">
                    @if(($invoiceSettings['show_logo'] ?? true) && $business->logo_path)
                        <img src="{{ asset('storage/' . $business->logo_path) }}" alt="Logo" class="w-14 h-14 object-contain rounded-lg border p-1">
                    @elseif($invoiceSettings['show_logo'] ?? true)
                        <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="w-14 h-14 object-contain rounded-lg border p-1 bg-white shadow-sm">
                    @endif
                    <div>
                        <div class="text-[9px] font-bold uppercase tracking-widest text-slate-400">{{ $invoiceSettings['copy_label'] ?? 'ORIGINAL FOR RECIPIENT' }}</div>
                        <h1 class="text-lg font-black uppercase leading-tight" style="color: {{ $accentColor }};">{{ $sellerName }}</h1>
                        @if($branchSubtitle)
                            <div class="text-xs font-bold text-indigo-700"><i class="fa-solid fa-store mr-1"></i> {{ $branchSubtitle }}</div>
                        @endif
                        <p class="text-[11px] text-slate-600 print-text-xs leading-tight">{{ $sellerAddress }}, {{ $sellerCity }}, {{ $sellerStateName }} - {{ $sellerPincode }}</p>
                        <p class="text-[11px] text-slate-600 print-text-xs leading-tight">Phone: {{ $sellerPhone }} | Email: {{ $sellerEmail }}</p>
                    </div>
                </div>

                <div class="text-right space-y-0.5">
                    <div class="inline-block px-2.5 py-0.5 text-white font-bold text-xs uppercase tracking-wider rounded"
                         style="background-color: {{ $primaryColor }};">
                        {{ $invoice->document_type_label }}
                    </div>
                    <div class="text-sm font-bold text-slate-900">No: <span class="font-mono font-black">{{ $invoice->document_number }}</span></div>
                    <div class="text-[11px] text-slate-600">Date: <strong class="font-mono">{{ $invoice->document_date->format('d-M-Y') }}</strong></div>
                    @if($invoice->due_date)
                        <div class="text-[10px] text-slate-500">Due: <strong class="font-mono">{{ $invoice->due_date->format('d-M-Y') }}</strong></div>
                    @endif
                    <div class="text-[11px] font-bold" style="color: {{ $primaryColor }};">
                        POS: {{ $invoice->place_of_supply_state_code }} - {{ $invoice->place_of_supply_name }}
                    </div>
                    <div class="text-[10px] text-slate-500">
                        Supply: {{ $invoice->gst_supply_type }} ({{ $invoice->is_inter_state ? 'Inter-State IGST' : 'Intra-State CGST+SGST' }})
                    </div>
                </div>
            </div>
        @endif

        <!-- Statutory Identifiers Bar (Compact Inline Row) -->
        @if($invoiceSettings['show_statutory_identifiers'] ?? true)
        <div class="mb-3 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[10.5px] print-text-xs font-mono flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-slate-800">
            <div><strong>GSTIN:</strong> {{ $sellerGstin ?: 'N/A' }}</div>
            <div><strong>PAN:</strong> {{ $business->pan_number ?: 'N/A' }}</div>
            <div><strong>CIN:</strong> {{ $business->cin_number ?: 'N/A' }}</div>
            @if($business->fssai_license)
                <div><strong>FSSAI:</strong> {{ $business->fssai_license }}</div>
            @endif
            @if($business->iec_code)
                <div><strong>IEC:</strong> {{ $business->iec_code }}</div>
            @endif
            @if($business->duns_number)
                <div><strong>D-U-N-S:</strong> {{ $business->duns_number }}</div>
            @endif
        </div>
        @endif

        <!-- Logistics & PO Strip (Only if populated) -->
        @php
            $resolvedPoNumber  = $invoice->po_number ?: ($invoiceSettings['default_po_number'] ?? '');
            $resolvedTransport = $invoice->transport_details ?: ($invoiceSettings['default_transport'] ?? '');
            $resolvedEwayNo    = $invoice->eway_bill_number ?: ($invoiceSettings['default_eway_number'] ?? '');
            $resolvedBilling   = $invoice->billing_address ?: ($invoice->party?->full_billing_address ?: ($invoiceSettings['default_billing_address'] ?? ''));
            $resolvedShipping  = $invoice->shipping_address ?: ($invoice->party?->full_shipping_address ?: ($invoiceSettings['default_shipping_address'] ?? ''));
        @endphp

        @if((($invoiceSettings['show_po_number'] ?? true) && $resolvedPoNumber) || (($invoiceSettings['show_transport'] ?? true) && $resolvedTransport) || (($invoiceSettings['show_eway_number'] ?? true) && $resolvedEwayNo))
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 px-3 py-1.5 mb-3 rounded-lg bg-indigo-50/50 border border-indigo-200 text-[11px] print-text-xs">
            @if($invoiceSettings['show_po_number'] ?? true && $resolvedPoNumber)
                <div>
                    <span class="text-slate-500 font-semibold uppercase text-[9px] block">PO Number:</span>
                    <strong class="font-mono text-slate-900">{{ $resolvedPoNumber }}</strong>
                    @if($invoice->po_date)
                        <span class="text-[10px] text-slate-500">({{ $invoice->po_date->format('d-M-Y') }})</span>
                    @endif
                </div>
            @endif
            @if($invoiceSettings['show_transport'] ?? true && $resolvedTransport)
                <div>
                    <span class="text-slate-500 font-semibold uppercase text-[9px] block">Transport / Vehicle:</span>
                    <strong class="text-slate-900">{{ $resolvedTransport }}</strong>
                </div>
            @endif
            @if($invoiceSettings['show_eway_number'] ?? true && $resolvedEwayNo)
                <div>
                    <span class="text-slate-500 font-semibold uppercase text-[9px] block">E-Way Bill No:</span>
                    <strong class="font-mono text-indigo-700">{{ $resolvedEwayNo }}</strong>
                </div>
            @endif
        </div>
        @endif

        <!-- Parties Section: Strictly 2 Columns (Billed To vs Shipped To) -->
        <div class="grid grid-cols-1 md:grid-cols-2 print-grid-2 gap-3 text-xs border-b pb-3 mb-3">
            <!-- Col 1: Billed To (Buyer) -->
            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                <div class="font-bold uppercase text-[10px] text-slate-500 mb-0.5"><i class="fa-solid fa-file-invoice text-indigo-600 mr-1"></i>Billed To (Buyer):</div>
                <div class="text-xs font-black text-slate-900">{{ $invoice->party?->name }}</div>
                <div class="text-[11px] print-text-xs text-slate-700 mt-0.5 leading-snug">{{ $resolvedBilling }}</div>
                <div class="text-[11px] print-text-xs text-slate-600 mt-0.5">State: {{ $invoice->party?->billing_state_code }} - {{ $invoice->party?->billing_state_name }} | Ph: {{ $invoice->party?->phone }}</div>
                <div class="mt-1 pt-1 border-t font-mono text-[10.5px] print-text-xs text-slate-800 flex flex-wrap gap-x-3">
                    <span><strong>GSTIN:</strong> {{ $invoice->party?->gstin ?: 'Unregistered' }}</span>
                    @if($invoice->party?->pan_number)
                        <span><strong>PAN:</strong> {{ $invoice->party->pan_number }}</span>
                    @endif
                </div>
            </div>

            <!-- Col 2: Shipped To (Consignee) -->
            <div class="p-2.5 rounded-lg bg-indigo-50/30 border border-indigo-200">
                <div class="font-bold uppercase text-[10px] text-indigo-900 mb-0.5"><i class="fa-solid fa-truck-fast text-indigo-600 mr-1"></i>Shipped To (Consignee):</div>
                <div class="text-xs font-black text-slate-900">{{ $invoice->party?->name }}</div>
                <div class="text-[11px] print-text-xs text-slate-700 mt-0.5 leading-snug">{{ $resolvedShipping }}</div>
                <div class="text-[11px] print-text-xs text-slate-600 mt-0.5">
                    POS: {{ $invoice->place_of_supply_state_code }} - {{ $invoice->place_of_supply_name }}
                </div>
                @if($invoice->party?->fssai_license)
                <div class="mt-1 pt-1 border-t border-indigo-200/70 font-mono text-[10.5px] print-text-xs text-slate-800">
                    <strong>FSSAI:</strong> {{ $invoice->party->fssai_license }}
                </div>
                @endif
            </div>
        </div>

        <!-- Line Items Table (Compact Padding for 1-Page Guarantee) -->
        <div class="overflow-x-auto mb-3">
            <table class="w-full text-left text-xs border border-slate-300 print-table">
                <thead class="text-white uppercase" style="background-color: {{ $primaryColor }};">
                    <tr>
                        <th class="p-1.5 border-r border-white/20 text-center w-8">#</th>
                        <th class="p-1.5 border-r border-white/20">Item Description</th>
                        <th class="p-1.5 border-r border-white/20 text-center w-20">HSN/SAC</th>
                        <th class="p-1.5 border-r border-white/20 text-right w-24">Qty & Unit</th>
                        <th class="p-1.5 border-r border-white/20 text-right w-20">Rate</th>
                        @if($invoiceSettings['show_discount_column'] ?? true)
                            <th class="p-1.5 border-r border-white/20 text-right w-16">Disc</th>
                        @endif
                        <th class="p-1.5 border-r border-white/20 text-right w-24">Taxable</th>
                        @if($invoice->is_inter_state)
                            <th class="p-1.5 border-r border-white/20 text-right w-24">IGST</th>
                        @else
                            <th class="p-1.5 border-r border-white/20 text-right w-20">CGST</th>
                            <th class="p-1.5 border-r border-white/20 text-right w-20">SGST</th>
                        @endif
                        <th class="p-1.5 text-right w-24">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-800">
                    @foreach($invoice->items as $idx => $item)
                        <tr class="hover:bg-slate-50/80">
                            <td class="p-1.5 border-r text-center font-mono">{{ $idx + 1 }}</td>
                            <td class="p-1.5 border-r">
                                <div class="font-bold text-slate-900 leading-tight">{{ $item->item_name }}</div>
                                @if(($invoiceSettings['show_multi_unit_conversion'] ?? true) && $item->conversion_to_primary > 1)
                                    <div class="text-[9px] text-emerald-700 font-medium leading-none">
                                        Multi-Unit: {{ number_format($item->quantity, 2) }} {{ $item->unit_short_name }} = {{ number_format($item->primary_unit_quantity, 2) }} Primary Units
                                    </div>
                                @endif
                                @if($item->description)
                                    <div class="text-[9.5px] text-slate-500 leading-tight">{{ $item->description }}</div>
                                @endif
                            </td>
                            <td class="p-1.5 border-r text-center font-mono text-[10.5px]">{{ $item->hsn_sac_code }}</td>
                            <td class="p-1.5 border-r text-right font-mono">{{ number_format($item->quantity, 2) }} {{ $item->unit_short_name }}</td>
                            <td class="p-1.5 border-r text-right font-mono">₹{{ number_format($item->unit_price, 2) }}</td>
                            @if($invoiceSettings['show_discount_column'] ?? true)
                                <td class="p-1.5 border-r text-right font-mono">₹{{ number_format($item->discount_amount, 2) }}</td>
                            @endif
                            <td class="p-1.5 border-r text-right font-mono">₹{{ number_format($item->taxable_value, 2) }}</td>
                            @if($invoice->is_inter_state)
                                <td class="p-1.5 border-r text-right font-mono text-[10.5px]">
                                    ₹{{ number_format($item->igst_amount, 2) }} <span class="text-[9px] text-slate-400">({{ number_format($item->igst_rate, 1) }}%)</span>
                                </td>
                            @else
                                <td class="p-1.5 border-r text-right font-mono text-[10.5px]">
                                    ₹{{ number_format($item->cgst_amount, 2) }} <span class="text-[9px] text-slate-400">({{ number_format($item->cgst_rate, 1) }}%)</span>
                                </td>
                                <td class="p-1.5 border-r text-right font-mono text-[10.5px]">
                                    ₹{{ number_format($item->sgst_amount, 2) }} <span class="text-[9px] text-slate-400">({{ number_format($item->sgst_rate, 1) }}%)</span>
                                </td>
                            @endif
                            <td class="p-1.5 text-right font-mono font-bold text-slate-900">₹{{ number_format($item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Optional HSN/SAC Tax Summary Table (Compact) -->
        @if($invoiceSettings['show_hsn_summary'] ?? true)
        <div class="mb-3">
            <div class="text-[10px] font-bold uppercase text-slate-500 mb-0.5">HSN / SAC GST Tax Summary</div>
            <table class="w-full text-left text-[10px] print-table border border-slate-200 font-mono">
                <thead class="bg-slate-100 text-slate-600">
                    <tr>
                        <th class="p-1 border-r">HSN/SAC</th>
                        <th class="p-1 border-r text-right">Taxable Value</th>
                        <th class="p-1 border-r text-right">CGST</th>
                        <th class="p-1 border-r text-right">SGST</th>
                        <th class="p-1 border-r text-right">IGST</th>
                        <th class="p-1 text-right">Total Tax</th>
                    </tr>
                </thead>
                <tbody class="divide-y text-slate-700">
                    @foreach($hsnGroups as $hsn => $grpItems)
                        <tr>
                            <td class="p-1 border-r font-bold">{{ $hsn }}</td>
                            <td class="p-1 border-r text-right">₹{{ number_format($grpItems->sum('taxable_value'), 2) }}</td>
                            <td class="p-1 border-r text-right">₹{{ number_format($grpItems->sum('cgst_amount'), 2) }}</td>
                            <td class="p-1 border-r text-right">₹{{ number_format($grpItems->sum('sgst_amount'), 2) }}</td>
                            <td class="p-1 border-r text-right">₹{{ number_format($grpItems->sum('igst_amount'), 2) }}</td>
                            <td class="p-1 text-right font-bold">₹{{ number_format($grpItems->sum('cgst_amount') + $grpItems->sum('sgst_amount') + $grpItems->sum('igst_amount'), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- Bottom Section: 2 Columns (Bank Details & Terms Left | Totals & Signature Right) -->
        <div class="grid grid-cols-1 md:grid-cols-2 print-grid-2 gap-4 pt-2 border-t border-slate-200">
            <!-- Left Column: Bank Details, Amount in Words, Terms -->
            <div class="space-y-2 text-xs print-text-xs text-slate-600">
                <!-- Explicit NEFT / RTGS / IMPS Bank Details -->
                @if($invoiceSettings['show_bank_neft_rtgs_details'] ?? true)
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="font-bold uppercase text-[10px] text-slate-700 mb-1 flex items-center justify-between">
                        <span><i class="fa-solid fa-building-columns text-indigo-600 mr-1"></i>Bank Details (NEFT / RTGS / IMPS)</span>
                        <span class="text-[9px] bg-indigo-100 text-indigo-800 px-1.5 py-0.5 rounded font-mono font-bold">{{ $bankDetails['bank_name'] }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-x-2 gap-y-0.5 text-[10.5px] print-text-xs">
                        <div><span class="text-slate-500">Account Name:</span> <strong class="text-slate-900 block truncate">{{ $bankDetails['account_name'] }}</strong></div>
                        <div><span class="text-slate-500">Account No:</span> <strong class="font-mono text-slate-900 block">{{ $bankDetails['account_number'] }}</strong></div>
                        <div><span class="text-slate-500">IFSC Code:</span> <strong class="font-mono text-indigo-700 block">{{ $bankDetails['ifsc_code'] }}</strong></div>
                        <div><span class="text-slate-500">Branch:</span> <strong class="text-slate-800 block truncate">{{ $bankDetails['branch'] }}</strong></div>
                    </div>
                    @if(!empty($upiVpa))
                        <div class="mt-1 pt-1 border-t border-slate-200 font-mono text-[10px] text-indigo-900">
                            <strong>UPI ID:</strong> {{ $upiVpa }}
                        </div>
                    @endif
                </div>
                @endif

                <!-- Amount Chargeable in Words -->
                <div class="p-2 bg-slate-50 rounded-lg border border-slate-200">
                    <span class="text-slate-500 font-semibold uppercase text-[9px] block">Amount Chargeable (in words):</span>
                    <strong class="text-slate-900 text-xs italic">{{ \App\Helpers\IndianCurrencyHelper::formatWords((float)$invoice->grand_total) }}</strong>
                </div>

                <!-- Terms & Conditions -->
                <div>
                    <div class="font-bold text-[10px] uppercase text-slate-600">Terms & Conditions:</div>
                    <p class="whitespace-pre-line text-[10px] print-text-xs text-slate-500 leading-tight">{{ $invoice->terms_and_conditions ?: ($business->terms_and_conditions ?: '1. Goods once sold will not be taken back. 2. Interest @ 18% p.a. will be charged if payment is delayed beyond due date.') }}</p>
                </div>

                @if(!empty($invoiceSettings['footer_declaration']))
                    <div class="text-[9px] text-slate-400 italic leading-tight">{{ $invoiceSettings['footer_declaration'] }}</div>
                @endif
            </div>

            <!-- Right Column: Financial Totals Breakdown & Authorized Signatory -->
            <div class="flex flex-col justify-between space-y-3">
                <div class="space-y-1 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Taxable Value:</span>
                        <span class="font-mono font-bold">₹{{ number_format($invoice->taxable_amount, 2) }}</span>
                    </div>

                    @if($invoice->is_inter_state)
                        <div class="flex justify-between text-slate-600">
                            <span>Integrated GST (IGST):</span>
                            <span class="font-mono font-bold">₹{{ number_format($invoice->igst_amount, 2) }}</span>
                        </div>
                    @else
                        <div class="flex justify-between text-slate-600">
                            <span>Central GST (CGST):</span>
                            <span class="font-mono font-bold">₹{{ number_format($invoice->cgst_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>State GST (SGST):</span>
                            <span class="font-mono font-bold">₹{{ number_format($invoice->sgst_amount, 2) }}</span>
                        </div>
                    @endif

                    @if($invoice->shipping_charges > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Shipping & Freight:</span>
                            <span class="font-mono">₹{{ number_format($invoice->shipping_charges, 2) }}</span>
                        </div>
                    @endif

                    @if($invoice->round_off != 0)
                        <div class="flex justify-between text-slate-500 text-[11px]">
                            <span>Round Off:</span>
                            <span class="font-mono">{{ $invoice->round_off > 0 ? '+' : '' }}₹{{ number_format($invoice->round_off, 2) }}</span>
                        </div>
                    @endif

                    <!-- Grand Total Bar -->
                    <div class="flex justify-between text-sm font-black text-white px-3 py-1.5 rounded-lg"
                         style="background-color: {{ $primaryColor }};">
                        <span>Grand Total:</span>
                        <span class="font-mono text-base">₹{{ number_format($invoice->grand_total, 2) }}</span>
                    </div>

                    <div class="flex justify-between text-emerald-700 text-xs font-semibold pt-0.5">
                        <span>Paid Amount:</span>
                        <span class="font-mono">₹{{ number_format($invoice->paid_amount, 2) }}</span>
                    </div>

                    <div class="flex justify-between text-rose-600 font-bold text-xs">
                        <span>Balance Due:</span>
                        <span class="font-mono">₹{{ number_format($invoice->balance_due, 2) }}</span>
                    </div>
                </div>

                <!-- Authorized Signatory Card -->
                @if($invoiceSettings['show_signature'] ?? true)
                <div class="text-right pt-2 border-t border-dashed border-slate-300">
                    <div class="text-[11px] font-bold text-slate-800">{{ $invoiceSettings['authorized_signatory_label'] ?? ('For ' . $business->business_name) }}</div>
                    @if($business->signature_path)
                        <img src="{{ asset('storage/' . $business->signature_path) }}" alt="Signature" class="h-10 ml-auto object-contain my-1">
                    @else
                        <div class="h-10"></div>
                    @endif
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">Authorized Signatory</div>
                </div>
                @endif
            </div>
        </div>

        <!-- 1-Page Print Footer -->
        <div class="mt-4 pt-2 border-t text-center text-[10px] text-slate-400">
            <span>This is a computer-generated document. No signature is required.</span>
            <span class="mx-2">•</span>
            <span class="font-semibold text-slate-500">TaxKrit GST ERP — Powered & Developed by Mondique Solutions (OPC) Private Limited</span>
        </div>
    </div>

    <!-- Send Invoice to Customer Panel (Screen only, Hidden on Print) -->
    <div id="send-panel" class="bg-gradient-to-r from-emerald-50 via-teal-50 to-indigo-50 rounded-2xl border border-emerald-200 shadow-sm p-5 no-print"
         x-data="{
            channel: 'both',
            email: '{{ addslashes($invoice->party?->email ?? '') }}',
            phone: '{{ addslashes($invoice->party?->phone ?? '') }}',
            customMessage: '',
            sending: false,
            statusMsg: '',
            statusType: '',
            whatsappUrl: '',
            sendInvoice() {
                this.sending = true;
                this.statusMsg = '';
                fetch('{{ route('invoices.send', $invoice->id) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        channel: this.channel,
                        email: this.email,
                        phone: this.phone,
                        recipient_email: this.email,
                        recipient_phone: this.phone,
                        custom_message: this.customMessage
                    })
                })
                .then(async res => {
                    const data = await res.json();
                    this.sending = false;
                    if (res.ok && (data.success || data.status === 'success')) {
                        this.statusType = 'success';
                        this.statusMsg = data.message || 'Invoice dispatched successfully!';
                        if (data.whatsapp_url) {
                            this.whatsappUrl = data.whatsapp_url;
                            window.open(data.whatsapp_url, '_blank');
                        }
                    } else {
                        this.statusType = 'error';
                        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                        this.statusMsg = firstErr || data.message || 'Error dispatching invoice.';
                    }
                })
                .catch(err => {
                    this.sending = false;
                    this.statusType = 'error';
                    this.statusMsg = 'Network or server error while dispatching invoice.';
                });
            }
         }">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg shadow-sm">
                    <i class="fa-brands fa-whatsapp"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Send {{ $invoice->document_type_label }} to Customer</h3>
                    <p class="text-xs text-slate-500">Instant dispatch via WhatsApp Direct-Link and SMTP Email (with A4 PDF attached)</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="channel='whatsapp'; sendInvoice()" :disabled="sending || !phone"
                        class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm flex items-center gap-1.5 disabled:opacity-50">
                    <i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp Quick Send
                </button>
                <button type="button" @click="channel='email'; sendInvoice()" :disabled="sending || !email"
                        class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm flex items-center gap-1.5 disabled:opacity-50">
                    <i class="fa-solid fa-envelope text-sm"></i> Email PDF
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs mb-3">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Dispatch Channel</label>
                <select x-model="channel" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-medium">
                    <option value="both">Both (WhatsApp + Email PDF)</option>
                    <option value="whatsapp">WhatsApp Direct-Link</option>
                    <option value="email">Email Only (A4 PDF Attached)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Customer WhatsApp Mobile</label>
                <input type="text" x-model="phone" placeholder="10-digit mobile number"
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Customer Email Address</label>
                <input type="email" x-model="email" placeholder="customer@domain.com"
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
            </div>
            <div class="flex items-end">
                <button type="button" @click="sendInvoice()" :disabled="sending"
                        class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-lg shadow-sm flex items-center justify-center gap-2 disabled:opacity-60">
                    <i class="fa-solid fa-paper-plane" :class="{'fa-spin': sending}"></i>
                    <span x-text="sending ? 'Dispatching...' : 'Dispatch Document'"></span>
                </button>
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Custom Note / Payment Instructions</label>
            <input type="text" x-model="customMessage" placeholder="E.g., Thank you for your business. Please find attached invoice for payment."
                   class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white text-xs">
        </div>

        <!-- Feedback Alert -->
        <template x-if="statusMsg">
            <div class="mt-3 p-3 rounded-xl text-xs flex items-center justify-between"
                 :class="statusType === 'success' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-rose-100 text-rose-800 border border-rose-300'">
                <div class="flex items-center gap-2">
                    <i class="fa-solid" :class="statusType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-circle-exclamation text-rose-600'"></i>
                    <span x-text="statusMsg"></span>
                </div>
                <template x-if="whatsappUrl">
                    <a :href="whatsappUrl" target="_blank" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg ml-3 inline-flex items-center gap-1">
                        <i class="fa-brands fa-whatsapp"></i> Open WhatsApp Web
                    </a>
                </template>
            </div>
        </template>
    </div>

    <!-- Payment Settlement Panel (Screen only) -->
    @if($invoice->balance_due > 0 && !in_array($invoice->document_type, ['quotation', 'purchase_order', 'proforma_invoice']))
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 no-print" x-data="{
        showUpiQr: false,
        upiId: '{{ trim($upiVpa ?: ($business->upi_id ?? '')) }}',
        amount: Number({{ (float) $invoice->balance_due }}).toFixed(2),
        payeeName: '{{ addslashes(trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 ]/', '', $bankDetails['account_name'] ?: $business->business_name)))) }}',
        get upiUrl() {
            const pa = this.upiId.trim().replace(/\s+/g, '');
            const pn = encodeURIComponent(this.payeeName || 'Merchant');
            const am = Number(this.amount || 0).toFixed(2);
            const tn = encodeURIComponent('{{ preg_replace('/[^A-Za-z0-9\-]/', '', $invoice->document_number) }}');
            return `upi://pay?pa=${pa}&pn=${pn}&am=${am}&cu=INR&tn=${tn}`;
        },
        get qrApiUrl() {
            return 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=M&margin=4&data=' + encodeURIComponent(this.upiUrl);
        }
    }">
        <h3 class="font-bold text-slate-900 mb-3 text-sm flex items-center gap-2">
            <i class="fa-solid fa-bolt text-amber-500"></i>
            Record / Collect Balance &nbsp;<span class="font-mono text-indigo-700">₹{{ number_format($invoice->balance_due, 2) }}</span>
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            {{-- Left: Record Payment Form --}}
            <div>
                <form action="{{ route('payments.store') }}" method="POST" class="space-y-3 text-sm">
                    @csrf
                    <input type="hidden" name="party_id" value="{{ $invoice->party_id }}">
                    <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                    <input type="hidden" name="payment_type" value="{{ $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received' }}">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Amount (₹)</label>
                            <input type="number" step="0.01" name="amount" value="{{ $invoice->balance_due }}" required class="w-full border rounded-lg px-3 py-1.5 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Payment Mode</label>
                            <select name="payment_mode" class="w-full border rounded-lg px-3 py-1.5 text-xs">
                                <option value="upi_qr">BHIM UPI (Scan & Pay)</option>
                                <option value="bank_transfer">NEFT / RTGS / IMPS</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="razorpay">Razorpay PG</option>
                                <option value="phonepe">PhonePe PG</option>
                                <option value="paytm">Paytm PG</option>
                                <option value="cashfree">Cashfree PG</option>
                                <option value="instamojo">Instamojo PG</option>
                            </select>
                                <option value="razorpay">Razorpay PG</option>
                                <option value="bank_transfer">NEFT / RTGS / IMPS</option>
                                <option value="cash">Cash Counter</option>
                                <option value="cheque">Cheque / DD</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">UTR / UPI Ref No.</label>
                        <input type="text" name="gateway_transaction_id" placeholder="UPI Txn ID / UTR / Cheque No." class="w-full border rounded-lg px-3 py-1.5 font-mono text-xs">
                    </div>
                    <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg shadow-sm text-xs">
                        <i class="fa-solid fa-check mr-1"></i> Record Payment Received
                    </button>
                </form>
            </div>
            {{-- Right: BHIM UPI QR Code --}}
            @if($business->upi_id)
            <div class="border border-indigo-100 bg-indigo-50 rounded-xl p-4 flex flex-col items-center">
                <div class="text-xs font-bold uppercase tracking-wide text-indigo-700 mb-2 flex items-center gap-2">
                    <i class="fa-solid fa-qrcode text-indigo-600 text-lg"></i>
                    BHIM UPI QR Code — Scan & Pay
                </div>
                <img :src="qrApiUrl" alt="BHIM UPI QR Code" class="rounded-xl border-4 border-white shadow-md w-40 h-40 object-contain bg-white">
                <div class="mt-2 font-mono text-xs text-indigo-800 font-bold">{{ $business->upi_id }}</div>
                <div class="text-[11px] text-slate-500 mt-1 text-center">Amount: <strong>₹{{ number_format($invoice->balance_due, 2) }}</strong><br>Open any BHIM UPI app and scan the QR above</div>
                <div class="flex gap-2 mt-3">
                    <a :href="upiUrl" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg flex items-center gap-1.5">
                        <i class="fa-solid fa-mobile-screen"></i> Open in BHIM App
                    </a>
                    <a :href="qrApiUrl" download="bhim-upi-qr.png" class="px-3 py-1.5 bg-white border border-indigo-200 text-indigo-700 text-xs font-bold rounded-lg flex items-center gap-1.5 hover:bg-indigo-50">
                        <i class="fa-solid fa-download"></i> Save QR
                    </a>
                    <button type="button" @click="navigator.clipboard.writeText(upiUrl); alert('UPI Payment Link copied!');" class="px-3 py-1.5 bg-white border border-indigo-200 text-indigo-700 text-xs font-bold rounded-lg flex items-center gap-1.5 hover:bg-indigo-50">
                        <i class="fa-solid fa-link"></i> Copy Link
                    </button>
                </div>
            </div>
            @else
            <div class="border border-dashed border-slate-300 rounded-xl p-4 flex flex-col items-center justify-center text-center text-slate-400">
                <i class="fa-solid fa-qrcode text-3xl mb-2"></i>
                <p class="text-xs font-semibold">BHIM UPI QR not configured</p>
                <a href="{{ route('business.profile') }}" class="mt-2 text-xs text-indigo-600 hover:underline">Add UPI ID in Business Profile →</a>
            </div>
            @endif
        </div>

        {{-- Online Payment Gateway Checkout Integration --}}
        <div class="mt-5 pt-4 border-t border-slate-200" x-data="{
            pgLoading: false,
            pgSession: null,
            pgError: '',
            pgTxnId: '',
            async startGateway(gateway) {
                this.pgLoading = true;
                this.pgError = '';
                this.pgSession = null;
                try {
                    const res = await fetch(@js(route('invoices.pay-online', $invoice->id)), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': @js(csrf_token()),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            gateway: gateway,
                            amount: {{ (float) $invoice->balance_due }}
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || data.status !== 'success') {
                        this.pgError = data.message || 'Unable to initialize payment gateway.';
                        return;
                    }
                    this.pgSession = data.gateway_session;

                    if (gateway === 'razorpay' && window.Razorpay && this.pgSession.key_id) {
                        const rzp = new window.Razorpay({
                            key: this.pgSession.key_id,
                            amount: this.pgSession.amount_paise,
                            currency: this.pgSession.currency || 'INR',
                            name: @js($business->business_name ?? 'TaxKrit ERP'),
                            description: 'Invoice {{ $invoice->document_number }}',
                            prefill: {
                                name: this.pgSession.customer_name || '',
                                email: this.pgSession.customer_email || '',
                                contact: this.pgSession.customer_phone || ''
                            },
                            handler: (response) => {
                                this.recordGatewaySuccess('razorpay', this.pgSession.gateway_order_id, response.razorpay_payment_id, response.razorpay_signature || '');
                            }
                        });
                        rzp.open();
                    }
                } catch (e) {
                    this.pgError = 'Network error initializing payment gateway.';
                } finally {
                    this.pgLoading = false;
                }
            },
            async recordGatewaySuccess(gateway, orderId, txnId, signature) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = @js(route('payments.store'));
                const fields = {
                    _token: @js(csrf_token()),
                    party_id: '{{ $invoice->party_id }}',
                    invoice_id: '{{ $invoice->id }}',
                    payment_type: '{{ $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received' }}',
                    payment_date: '{{ date('Y-m-d') }}',
                    amount: '{{ (float) $invoice->balance_due }}',
                    payment_mode: gateway,
                    gateway_order_id: orderId || '',
                    gateway_transaction_id: txnId || ('TXN-' + Date.now()),
                    gateway_signature: signature || '',
                    reference_notes: 'Paid online via ' + gateway.toUpperCase()
                };
                for (const [k, v] of Object.entries(fields)) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = k;
                    inp.value = v;
                    form.appendChild(inp);
                }
                document.body.appendChild(form);
                form.submit();
            }
        }">
            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wide text-slate-700 flex items-center gap-2">
                        <i class="fa-solid fa-credit-card text-indigo-600"></i>
                        Pay Online via Indian Payment Gateways
                    </h4>
                    <p class="text-[11px] text-slate-500">Collect Cards, NetBanking, or UPI directly against Invoice {{ $invoice->document_number }}.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @php
                        $pgList = collect($enabledGateways ?? [])->pluck('gateway_name')->filter(fn($g) => in_array($g, ['razorpay', 'phonepe']))->values();
                        if ($pgList->isEmpty()) {
                            $pgList = collect(['razorpay', 'phonepe']);
                        }
                    @endphp
                    @foreach($pgList as $pgName)
                        <button type="button" @click="startGateway('{{ $pgName }}')" :disabled="pgLoading"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold text-white shadow-sm inline-flex items-center gap-1.5 transition {{ $pgName === 'razorpay' ? 'bg-blue-600 hover:bg-blue-700' : 'bg-purple-600 hover:bg-purple-700' }}">
                            <i class="fa-solid fa-bolt"></i>
                            Pay with {{ ucfirst($pgName) }} (₹{{ number_format($invoice->balance_due, 2) }})
                        </button>
                    @endforeach
                    <button type="button" @click="navigator.clipboard.writeText(@js($invoice->getPublicPdfUrl())); alert('Direct PDF Download Link (No Login) copied!');"
                            class="px-3 py-2 rounded-xl text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-file-pdf"></i> Copy Direct PDF Link
                    </button>
                    <button type="button" @click="navigator.clipboard.writeText(@js($invoice->getPublicPaymentUrl())); alert('Client Payment Link copied! Share it on WhatsApp or Email.');"
                            class="px-3 py-2 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-share-nodes"></i> Copy Client Payment Link
                    </button>
                    <a href="{{ route('business.profile') }}" class="px-3 py-2 rounded-xl text-xs font-semibold border border-slate-300 text-slate-600 hover:bg-slate-50">
                        Configure Gateways
                    </a>
                </div>
            </div>

            <div x-show="pgError" x-cloak class="mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold" x-text="pgError"></div>

            <div x-show="pgSession" x-cloak class="mt-3 p-4 rounded-xl bg-indigo-50 border border-indigo-200 text-xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-indigo-900">
                        Gateway Session Initialized: <span class="uppercase" x-text="pgSession?.gateway"></span>
                    </span>
                    <span class="font-mono text-[11px] bg-white px-2 py-0.5 rounded border border-indigo-200" x-text="pgSession?.gateway_order_id"></span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" x-model="pgTxnId" placeholder="Enter Gateway Payment / Txn ID to confirm settlement" class="flex-1 min-w-[220px] border border-indigo-200 rounded-lg px-3 py-1.5 bg-white font-mono">
                    <button type="button" @click="recordGatewaySuccess(pgSession.gateway, pgSession.gateway_order_id, pgTxnId, '')"
                            class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg">
                        Confirm &amp; Mark Paid
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
