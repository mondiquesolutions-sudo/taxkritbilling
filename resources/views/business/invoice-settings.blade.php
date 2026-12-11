@extends('layouts.app')
@section('title', 'Invoice Settings, 7 Theme Templates & NEFT/RTGS/IMPS Account Setup')

@section('content')
<div class="space-y-8" x-data="{
    selectedTheme: '{{ $business->invoice_theme ?? 'theme_1_gst_corporate' }}',
    primaryColor: '{{ $settings['primary_color'] ?? '#4f46e5' }}',
    accentColor: '{{ $settings['accent_color'] ?? '#0f172a' }}',
    paperSize: '{{ $settings['paper_size'] ?? 'A4' }}',
    selectThemeCard(key, pri, acc) {
        this.selectedTheme = key;
        this.primaryColor = pri;
        this.accentColor = acc;
    }
}">
    <!-- Top Header Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-black text-slate-900">
                <i class="fa-solid fa-palette text-indigo-600 mr-2"></i>Invoice Settings & 7 Theme Templates
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Choose from 7 GST Tax Invoice Theme Templates, customize prefixes, paper size (A4/A5/Thermal), and NEFT/RTGS/IMPS Bank Account Settings.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($sampleInvoice)
                <a href="{{ route('invoices.show', $sampleInvoice->id) }}" class="px-3.5 py-2 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-xl text-xs font-bold hover:bg-indigo-100">
                    <i class="fa-solid fa-eye mr-1"></i> Preview Live Invoice (#{{ $sampleInvoice->document_number }})
                </a>
            @endif
        </div>
    </div>

    <form action="{{ route('business.invoice-settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
        @csrf
        <input type="hidden" name="invoice_theme" x-model="selectedTheme">

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 text-xs space-y-1">
                <div class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Please fix the following error(s):</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- =================================================================== -->
        <!-- SECTION 1: 7 GST INVOICE THEME TEMPLATES GALLERY                    -->
        <!-- =================================================================== -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
            <div class="flex items-center justify-between border-b pb-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">1. Select Invoice Theme Template (7 Ready-to-Print GST Themes)</h2>
                    <p class="text-xs text-slate-500">Click any of the 7 templates below to set your active print & PDF invoice design.</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200" x-text="'Active: ' + selectedTheme"></span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($invoiceThemes as $tKey => $tMeta)
                    <div @click="selectThemeCard('{{ $tKey }}', '{{ $tMeta['primary'] }}', '{{ $tMeta['accent'] }}')"
                         :class="selectedTheme === '{{ $tKey }}' ? 'ring-2 ring-indigo-600 border-indigo-600 bg-indigo-50/30' : 'border-slate-200 hover:border-slate-300 bg-white'"
                         class="rounded-2xl border p-4 cursor-pointer transition flex flex-col justify-between relative">

                        <div>
                            <!-- Mini Visual Wireframe Preview of Each Theme -->
                            <div class="h-24 rounded-xl mb-3 p-2.5 flex flex-col justify-between text-white shadow-inner"
                                 style="background: linear-gradient(135deg, {{ $tMeta['primary'] }}, {{ $tMeta['accent'] }});">
                                <div class="flex items-center justify-between text-[10px] font-bold">
                                    <span class="px-2 py-0.5 rounded bg-white/20 backdrop-blur">{{ $tMeta['badge'] }}</span>
                                    <span x-show="selectedTheme === '{{ $tKey }}'" class="bg-emerald-400 text-slate-950 px-2 py-0.5 rounded-full font-black">
                                        <i class="fa-solid fa-check"></i> ACTIVE
                                    </span>
                                </div>
                                <div class="space-y-1">
                                    <div class="h-2 w-2/3 bg-white/80 rounded"></div>
                                    <div class="h-1.5 w-full bg-white/40 rounded"></div>
                                    <div class="h-1.5 w-4/5 bg-white/40 rounded"></div>
                                </div>
                            </div>

                            <h3 class="font-bold text-sm text-slate-900">{{ $tMeta['name'] }}</h3>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">{{ $tMeta['description'] }}</p>
                        </div>

                        <div class="mt-3 pt-2.5 border-t flex items-center justify-between text-[11px]">
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded-full border" style="background-color: {{ $tMeta['primary'] }}"></span>
                                <span class="w-3.5 h-3.5 rounded-full border" style="background-color: {{ $tMeta['accent'] }}"></span>
                                <span class="font-mono text-slate-400">{{ $tMeta['primary'] }}</span>
                            </div>
                            @if($sampleInvoice)
                                <a href="{{ route('invoices.show', ['invoice' => $sampleInvoice->id, 'theme' => $tKey]) }}"
                                   @click.stop
                                   class="text-indigo-600 font-bold hover:underline">
                                    Live Preview →
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- SECTION 2: NEFT / RTGS / IMPS BANK ACCOUNT SETTINGS                 -->
        <!-- (Account Name, Account Number, IFSC Code, Branch)                   -->
        <!-- =================================================================== -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="border-b pb-3">
                <h2 class="text-lg font-bold text-slate-900">
                    <i class="fa-solid fa-building-columns text-emerald-600 mr-2"></i>2. NEFT / RTGS / IMPS Bank Account Settings (Printed on Invoices)
                </h2>
                <p class="text-xs text-slate-500">Configure your Beneficiary Account Name, Account Number, IFSC Code, and Branch for NEFT/RTGS/IMPS settlements.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">1. Account Name (Beneficiary Name) *</label>
                    <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $business->bank_account_name ?: $business->business_name) }}"
                           placeholder="e.g. Shree Krishna Agro & Foods Pvt. Ltd." class="w-full border rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">2. Account Number *</label>
                    <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $business->bank_account_number) }}"
                           placeholder="e.g. 50200059281742" class="w-full border rounded-xl px-3.5 py-2.5 font-mono font-bold">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">3. IFSC Code (11-Character) *</label>
                    <input type="text" name="bank_ifsc_code" value="{{ old('bank_ifsc_code', $business->bank_ifsc_code) }}"
                           placeholder="e.g. HDFC0000542" class="w-full border rounded-xl px-3.5 py-2.5 font-mono font-bold uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">4. Branch Name *</label>
                    <input type="text" name="bank_branch" value="{{ old('bank_branch', $business->bank_branch) }}"
                           placeholder="e.g. Andheri MIDC Corporate Branch, Mumbai" class="w-full border rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Bank Name</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $business->bank_name) }}"
                           placeholder="e.g. HDFC Bank Ltd" class="w-full border rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Dynamic BHIM UPI VPA ID</label>
                    <input type="text" name="upi_id" value="{{ old('upi_id', $business->upi_id) }}"
                           placeholder="e.g. skfoods@hdfcbank" class="w-full border rounded-xl px-3.5 py-2.5 font-mono">
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- SECTION 3: INVOICE PREFIXES, PAPER SIZE, COLORS & DISPLAY TOGGLES   -->
        <!-- =================================================================== -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
            <div class="border-b pb-3">
                <h2 class="text-lg font-bold text-slate-900">
                    <i class="fa-solid fa-sliders text-indigo-600 mr-2"></i>3. Document Numbering Prefixes, Paper Size & Layout Controls
                </h2>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-6 gap-4 text-sm">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Sales Invoice Prefix</label>
                    <input type="text" name="invoice_prefix" value="{{ $business->invoice_prefix ?: 'INV-' }}" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Purchase Bill Prefix</label>
                    <input type="text" name="purchase_prefix" value="{{ $business->purchase_prefix ?: 'PUR-' }}" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Sales Return Prefix</label>
                    <input type="text" name="sales_return_prefix" value="{{ $business->sales_return_prefix ?: 'SRN-' }}" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Purchase Order Prefix</label>
                    <input type="text" name="po_prefix" value="{{ $business->po_prefix ?: 'PO-' }}" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Quotation Prefix</label>
                    <input type="text" name="quotation_prefix" value="{{ $business->quotation_prefix ?: 'QTN-' }}" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Receipt Prefix</label>
                    <input type="text" name="receipt_prefix" value="{{ $business->receipt_prefix ?: 'RCP-' }}" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm pt-2">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Print Paper Size</label>
                    <select name="paper_size" x-model="paperSize" class="w-full border rounded-xl px-3 py-2">
                        <option value="A4">A4 Standard Tax Invoice (210 × 297 mm)</option>
                        <option value="A5">A5 Half-Page Landscape (148 × 210 mm)</option>
                        <option value="Thermal_80mm">Thermal POS 3-Inch (80mm Roll)</option>
                        <option value="Thermal_58mm">Thermal POS 2-Inch (58mm Roll)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Primary Theme Color</label>
                    <div class="flex items-center gap-2">
                        <input type="color" x-model="primaryColor" class="h-10 w-12 border rounded cursor-pointer">
                        <input type="text" name="primary_color" x-model="primaryColor" class="w-full border rounded-xl px-3 py-2 font-mono text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Secondary Accent Color</label>
                    <div class="flex items-center gap-2">
                        <input type="color" x-model="accentColor" class="h-10 w-12 border rounded cursor-pointer">
                        <input type="text" name="accent_color" x-model="accentColor" class="w-full border rounded-xl px-3 py-2 font-mono text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Invoice Copy Header Label</label>
                    <input type="text" name="copy_label" value="{{ $settings['copy_label'] ?? 'ORIGINAL FOR RECIPIENT' }}" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                </div>
            </div>

            <!-- Billing Address, Shipping Address, PO Number, Transport & E-Way Bill Number Settings -->
            <div class="bg-indigo-50/50 border border-indigo-200 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-indigo-200/70 pb-2.5">
                    <div>
                        <h3 class="text-sm font-black uppercase text-indigo-950">
                            <i class="fa-solid fa-truck-fast text-indigo-600 mr-1.5"></i>Billing Address, Shipping Address, PO Number, Transport & E-Way Bill Settings
                        </h3>
                        <p class="text-[11px] text-slate-600">Configure default addresses & dispatch fields printed on tax invoices.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Billing Address (Default / Company Billing Address)</label>
                        <textarea name="default_billing_address" rows="2" placeholder="Enter Billing Address..." class="w-full border rounded-xl px-3.5 py-2 text-xs bg-white">{{ old('default_billing_address', $settings['default_billing_address'] ?? '') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Shipping Address (Default / Dispatch Warehouse Address)</label>
                        <textarea name="default_shipping_address" rows="2" placeholder="Enter Shipping / Dispatch Address..." class="w-full border rounded-xl px-3.5 py-2 text-xs bg-white">{{ old('default_shipping_address', $settings['default_shipping_address'] ?? '') }}</textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">PO Number (Default / Reference PO No.)</label>
                        <input type="text" name="default_po_number" value="{{ old('default_po_number', $settings['default_po_number'] ?? '') }}"
                               placeholder="e.g. PO/2026/001" class="w-full border rounded-xl px-3.5 py-2 text-xs font-mono bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Transport (Transporter Name / Vehicle No.)</label>
                        <input type="text" name="default_transport" value="{{ old('default_transport', $settings['default_transport'] ?? 'Road / Surface Transport') }}"
                               placeholder="e.g. VRL Logistics • MH-04-AB-1234" class="w-full border rounded-xl px-3.5 py-2 text-xs bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">E-Way Bill Number (12-Digit E-Way No.)</label>
                        <input type="text" name="default_eway_number" value="{{ old('default_eway_number', $settings['default_eway_number'] ?? '') }}"
                               placeholder="e.g. 271009482716" class="w-full border rounded-xl px-3.5 py-2 text-xs font-mono bg-white">
                    </div>
                </div>
            </div>

            <!-- Show / Hide Print Toggles -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 pt-2 text-xs font-semibold text-slate-700">
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_logo" value="1" @checked($settings['show_logo'] ?? true)>
                    <span>Show Company Logo on Invoice</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_billing_address" value="1" @checked($settings['show_billing_address'] ?? true)>
                    <span>Show Billing Address on Invoice</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_shipping_address" value="1" @checked($settings['show_shipping_address'] ?? true)>
                    <span>Show Shipping Address on Invoice</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_po_number" value="1" @checked($settings['show_po_number'] ?? true)>
                    <span>Show PO Number on Invoice</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_transport" value="1" @checked($settings['show_transport'] ?? true)>
                    <span>Show Transport Details on Invoice</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_eway_number" value="1" @checked($settings['show_eway_number'] ?? true)>
                    <span>Show E-Way Bill Number on Invoice</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_statutory_identifiers" value="1" @checked($settings['show_statutory_identifiers'] ?? true)>
                    <span>Show Statutory IDs (GSTIN, PAN, FSSAI, DUNS, IEC, CIN)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_bank_neft_rtgs_details" value="1" @checked($settings['show_bank_neft_rtgs_details'] ?? true)>
                    <span>Show NEFT / RTGS / IMPS Bank Account Box</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_upi_qr" value="1" @checked($settings['show_upi_qr'] ?? true)>
                    <span>Show Dynamic BHIM UPI QR Code</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_hsn_summary" value="1" @checked($settings['show_hsn_summary'] ?? true)>
                    <span>Show HSN/SAC Tax Rate Summary Table</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_discount_column" value="1" @checked($settings['show_discount_column'] ?? true)>
                    <span>Show Item-wise Discount Column</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_multi_unit_conversion" value="1" @checked($settings['show_multi_unit_conversion'] ?? true)>
                    <span>Show Multi-Unit Conversion Subtext (e.g. 1 Box = 12 Pcs)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_amount_in_words" value="1" @checked($settings['show_amount_in_words'] ?? true)>
                    <span>Show Grand Total Amount in Words</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="show_signature" value="1" @checked($settings['show_signature'] ?? true)>
                    <span>Show Authorized Signatory Stamp / Sign</span>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm pt-2">
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Terms & Conditions (Printed on Invoices)</label>
                        <textarea name="terms_and_conditions" rows="4" class="w-full border rounded-xl px-3.5 py-2 text-xs">{{ $business->terms_and_conditions }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Statutory Declaration Footer</label>
                        <input type="text" name="footer_declaration" value="{{ $settings['footer_declaration'] ?? '' }}" class="w-full border rounded-xl px-3.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Additional Invoice Header Emails (Comma-Separated)</label>
                        <input type="text" name="additional_emails" value="{{ $settings['additional_emails'] ?? '' }}" placeholder="e.g. accounts@company.com, support@company.com" class="w-full border rounded-xl px-3.5 py-2 text-xs">
                    </div>
                </div>
                <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Authorized Signatory Caption</label>
                        <input type="text" name="authorized_signatory_label" value="{{ $settings['authorized_signatory_label'] ?? ('For ' . $business->business_name) }}" class="w-full border rounded-xl px-3.5 py-2 text-xs bg-white font-semibold">
                    </div>

                    <!-- Upload Sign Directly Under the Authorized Signatory Caption -->
                    <div class="pt-2 border-t border-slate-200">
                        <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">
                            <i class="fa-solid fa-signature text-indigo-600 mr-1"></i>Upload Sign / Authorized Signatory Stamp (PNG / JPG / WEBP / SVG, up to 5MB)
                        </label>
                        <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                            <input type="file" id="invoiceSigInput" name="signature" accept="image/*,.svg" class="flex-1 border rounded-xl px-3 py-2 text-xs bg-white">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow whitespace-nowrap">
                                <i class="fa-solid fa-upload mr-1"></i> Upload & Save Sign
                            </button>
                        </div>
                        <div id="invoiceSigPreviewBox" class="mt-2 {{ $business->signature_path ? 'flex' : 'hidden' }} items-center justify-between gap-3 p-2 bg-white rounded-xl border border-slate-200">
                            <div class="flex items-center gap-3">
                                <img id="invoiceSigPreviewImg" src="{{ $business->signature_path ? asset('storage/' . $business->signature_path) : '' }}" alt="Uploaded Sign" class="h-12 object-contain border rounded px-2 py-1 bg-slate-50">
                                <div id="invoiceSigStatusText" class="text-[11px] text-emerald-700 font-semibold">
                                    <i class="fa-solid fa-circle-check mr-1"></i>{{ $business->signature_path ? 'Current Authorized Sign Uploaded' : 'Selected Sign Ready to Save' }}
                                </div>
                            </div>
                            @if($business->signature_path)
                                <label class="flex items-center gap-1.5 text-[11px] text-red-600 font-semibold cursor-pointer">
                                    <input type="checkbox" name="remove_signature" value="1"> Remove
                                </label>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Select your signature image and click <strong>Upload &amp; Save Sign</strong> to print under the Authorized Signatory Caption across all 7 themes.</p>
                    </div>
                    <script>
                        document.getElementById('invoiceSigInput')?.addEventListener('change', function (e) {
                            const file = e.target.files && e.target.files[0];
                            if (!file) return;
                            const box = document.getElementById('invoiceSigPreviewBox');
                            const img = document.getElementById('invoiceSigPreviewImg');
                            const status = document.getElementById('invoiceSigStatusText');
                            const reader = new FileReader();
                            reader.onload = function (ev) {
                                img.src = ev.target.result;
                                box.classList.remove('hidden');
                                box.classList.add('flex');
                                status.innerHTML = '<i class="fa-solid fa-clock mr-1"></i>Preview ready — click "Upload & Save Sign" to save';
                                status.className = 'text-[11px] text-indigo-700 font-semibold';
                            };
                            reader.readAsDataURL(file);
                        });
                    </script>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t">
                <button type="submit" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-black rounded-xl shadow-lg">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Invoice Settings, Active Theme & NEFT/RTGS/IMPS Details
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
