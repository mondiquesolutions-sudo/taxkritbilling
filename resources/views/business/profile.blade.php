@extends('layouts.app')
@section('title', 'Business Profile, NEFT/RTGS/IMPS Account Settings & 7 Payment Gateways')

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Business Profile, NEFT/RTGS/IMPS & 7 Payment Gateways</h1>
            <p class="text-sm text-slate-500">Manage Company Logo, GSTIN, FSSAI License, D-U-N-S, IEC, PAN Card, CIN, NEFT/RTGS/IMPS Bank Account Settings, and 7 Indian Payment Gateways.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @php
                $subPayment = \App\Models\Payment::where('business_id', $business->id)
                    ->where(function($q) {
                        $q->where('payment_type', 'subscription')->orWhereNull('party_id');
                    })
                    ->latest('id')
                    ->first();
            @endphp
            @if($subPayment)
                <a href="{{ route('subscription.invoice', $subPayment->id) }}" target="_blank" class="px-4 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-bold hover:bg-emerald-100 flex items-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-file-invoice-dollar text-emerald-600"></i> Download Subscription GST Tax Invoice &darr;
                </a>
            @endif
            <a href="{{ route('business.invoice-settings') }}" class="px-4 py-2 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-xl text-xs font-bold hover:bg-indigo-100">
                <i class="fa-solid fa-palette mr-1"></i> Invoice Settings & 7 Theme Templates
            </a>
        </div>
    </div>

    <!-- Section 1: Business Profile, Logo, Statutory Registrations & NEFT/RTGS/IMPS Account Settings -->
    <form action="{{ route('business.profile.update') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
        @csrf
        <div class="border-b pb-3 flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-building-columns text-indigo-600 mr-2"></i>1. Company Identity, Logo & Statutory Registrations</h2>
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm">
                Save Business Profile & NEFT/RTGS/IMPS Settings
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Legal Business Name *</label>
                <input type="text" name="business_name" value="{{ old('business_name', $business->business_name) }}" required class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Trade / Brand Name</label>
                <input type="text" name="trade_name" value="{{ old('trade_name', $business->trade_name) }}" class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Constitution Type *</label>
                <select name="business_type" class="w-full border rounded-lg px-3 py-2">
                    @foreach(['pvt_ltd' => 'Private Limited (Pvt. Ltd.)', 'public_ltd' => 'Public Limited', 'llp' => 'LLP', 'partnership' => 'Partnership', 'proprietorship' => 'Sole Proprietorship'] as $val => $lbl)
                        <option value="{{ $val }}" @selected($business->business_type === $val)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Statutory Registration Cards / Numbers -->
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">GSTIN (15-Digit GST Number)</label>
                <input type="text" name="gstin" value="{{ old('gstin', $business->gstin) }}" placeholder="27AABCS1429B1Z1" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">PAN Card Number</label>
                <input type="text" name="pan_number" value="{{ old('pan_number', $business->pan_number) }}" placeholder="AABCS1429B" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">Company Identification No. (CIN)</label>
                <input type="text" name="cin_number" value="{{ old('cin_number', $business->cin_number) }}" placeholder="U15400MH2021PTC362819" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">FSSAI Food License No. (14-Digit)</label>
                <input type="text" name="fssai_license" value="{{ old('fssai_license', $business->fssai_license) }}" placeholder="11521002000481" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">D-U-N-S Number (Dun & Bradstreet)</label>
                <input type="text" name="duns_number" value="{{ old('duns_number', $business->duns_number) }}" placeholder="86-214-9035" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">IEC Code (Importer Exporter Code)</label>
                <input type="text" name="iec_code" value="{{ old('iec_code', $business->iec_code) }}" placeholder="0319048211" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">TAN Number</label>
                <input type="text" name="tan_number" value="{{ old('tan_number', $business->tan_number) }}" placeholder="MUMS94821B" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>
            <div class="bg-indigo-50/60 p-3 rounded-xl border border-indigo-100">
                <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">MSME / Udyam Reg. No.</label>
                <input type="text" name="msme_udyam_number" value="{{ old('msme_udyam_number', $business->msme_udyam_number) }}" placeholder="UDYAM-MH-19-0048219" class="w-full border rounded-lg px-3 py-2 font-mono">
            </div>

            <!-- Uploads: Logo, Authorized Signatory, PAN Card Copy (View & Save) -->
            <div class="md:col-span-4 bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-image text-indigo-600"></i>
                            Company Logo &amp; Authorized Signatory (View &amp; Save)
                        </h3>
                        <p class="text-[11px] text-slate-500">Upload PNG/JPG/SVG/WebP (Max 5 MB). Previews appear instantly and print on all 7 invoice themes &amp; PDFs.</p>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-floppy-disk"></i> Save Logo &amp; Signature
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Business Logo Card -->
                    <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase text-slate-700">Business Logo (PNG/JPG)</label>
                            @if($business->logo_path)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check mr-0.5"></i> Saved
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Not Uploaded</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="w-24 h-24 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden shrink-0">
                                @if($business->logo_path)
                                    <img id="logoPreviewImg" src="{{ asset('storage/' . $business->logo_path) }}" alt="Business Logo" class="max-w-full max-h-full object-contain p-1">
                                @else
                                    <img id="logoPreviewImg" src="" alt="Logo Preview" class="max-w-full max-h-full object-contain p-1 hidden">
                                    <span id="logoPlaceholder" class="text-[11px] text-slate-400 text-center px-2">No Logo</span>
                                @endif
                            </div>
                            <div class="flex-1 space-y-2">
                                <input type="file" name="logo" id="logoFileInput" accept="image/*"
                                       onchange="previewProfileImage(this, 'logoPreviewImg', 'logoPlaceholder')"
                                       class="w-full border rounded-lg px-2.5 py-1.5 text-xs bg-white">
                                @if($business->logo_path)
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 font-semibold cursor-pointer">
                                        <input type="checkbox" name="remove_logo" value="1" class="rounded border-rose-300 text-rose-600">
                                        Remove current logo on save
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Authorized Signatory Card -->
                    <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase text-slate-700">Authorized Signatory Stamp</label>
                            @if($business->signature_path)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check mr-0.5"></i> Saved
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Not Uploaded</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="w-24 h-24 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden shrink-0">
                                @if($business->signature_path)
                                    <img id="sigPreviewImg" src="{{ asset('storage/' . $business->signature_path) }}" alt="Authorized Signature" class="max-w-full max-h-full object-contain p-1">
                                @else
                                    <img id="sigPreviewImg" src="" alt="Signature Preview" class="max-w-full max-h-full object-contain p-1 hidden">
                                    <span id="sigPlaceholder" class="text-[11px] text-slate-400 text-center px-2">No Sign</span>
                                @endif
                            </div>
                            <div class="flex-1 space-y-2">
                                <input type="file" name="signature" id="sigFileInput" accept="image/*"
                                       onchange="previewProfileImage(this, 'sigPreviewImg', 'sigPlaceholder')"
                                       class="w-full border rounded-lg px-2.5 py-1.5 text-xs bg-white">
                                @if($business->signature_path)
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 font-semibold cursor-pointer">
                                        <input type="checkbox" name="remove_signature" value="1" class="rounded border-rose-300 text-rose-600">
                                        Remove current signature on save
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PAN Card Upload -->
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">PAN Card / Certificate Upload (PDF/Image)</label>
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="file" name="pan_card_attachment" class="flex-1 min-w-[220px] border rounded-lg px-3 py-1.5 text-xs bg-white">
                        @if($business->pan_card_file)
                            <a href="{{ asset('storage/' . $business->pan_card_file) }}" target="_blank" class="px-3 py-1.5 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-semibold hover:bg-indigo-100">
                                <i class="fa-solid fa-eye mr-1"></i> View Saved PAN Document
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <script>
                function previewProfileImage(input, imgId, placeholderId) {
                    const img = document.getElementById(imgId);
                    const placeholder = document.getElementById(placeholderId);
                    if (input.files && input.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function (e) {
                            img.src = e.target.result;
                            img.classList.remove('hidden');
                            if (placeholder) placeholder.classList.add('hidden');
                        };
                        reader.readAsDataURL(input.files[0]);
                    }
                }
            </script>

            <!-- Address & GST State Code -->
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Registered Street Address *</label>
                <input type="text" name="address_line1" value="{{ old('address_line1', $business->address_line1) }}" required class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">City & Pincode *</label>
                <div class="flex gap-2">
                    <input type="text" name="city" value="{{ old('city', $business->city) }}" required class="w-1/2 border rounded-lg px-3 py-2">
                    <input type="text" name="pincode" value="{{ old('pincode', $business->pincode) }}" required class="w-1/2 border rounded-lg px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST State Code (Origin State) *</label>
                @php $selectedStateCode = str_pad((string) old('state_code', $business->state_code), 2, '0', STR_PAD_LEFT); @endphp
                <select name="state_code" class="w-full border rounded-lg px-3 py-2">
                    @foreach($states as $code => $stateName)
                        @php $paddedCode = str_pad((string) $code, 2, '0', STR_PAD_LEFT); @endphp
                        <option value="{{ $paddedCode }}" @selected($selectedStateCode === $paddedCode)>{{ $paddedCode }} - {{ $stateName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Official Email *</label>
                <input type="email" name="email" value="{{ old('email', $business->email) }}" required class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Phone / WhatsApp *</label>
                <input type="text" name="phone" value="{{ old('phone', $business->phone) }}" required class="w-full border rounded-lg px-3 py-2">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Active Invoice Theme Template (7 Themes)</label>
                <select name="invoice_theme" class="w-full border rounded-lg px-3 py-2 font-semibold text-indigo-900 bg-indigo-50/40">
                    @foreach($invoiceThemes as $tKey => $tMeta)
                        <option value="{{ $tKey }}" @selected(($business->invoice_theme ?? 'theme_1_gst_corporate') === $tKey)>
                            {{ $tMeta['name'] }} ({{ $tMeta['badge'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4 flex justify-end">
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i> Save Address, GST State &amp; Profile
                </button>
            </div>

            <!-- Dedicated NEFT / RTGS / IMPS Bank Account Settings Block -->
            <div class="md:col-span-4 bg-emerald-50/60 p-4 rounded-xl border border-emerald-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-200/60 pb-2">
                    <div class="text-xs font-black uppercase text-emerald-900 flex items-center gap-1.5">
                        <i class="fa-solid fa-building-columns"></i>
                        <span>Primary Bank Account Details</span>
                    </div>
                    <a href="{{ route('business.bank-accounts.index') }}" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold rounded-lg shadow-sm inline-flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-plus-circle"></i>
                        <span>Add Separate Bank Account (No Overwrite)</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">1. Account Name *</label>
                        <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $business->bank_account_name ?: $business->business_name) }}"
                               placeholder="Account Holder Name" class="w-full border rounded-lg px-3 py-2 bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">2. Account Number *</label>
                        <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $business->bank_account_number) }}"
                               placeholder="50200059281742" class="w-full border rounded-lg px-3 py-2 font-mono font-bold bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">3. IFSC Code *</label>
                        <input type="text" name="bank_ifsc_code" value="{{ old('bank_ifsc_code', $business->bank_ifsc_code) }}"
                               placeholder="HDFC0000542" class="w-full border rounded-lg px-3 py-2 font-mono font-bold uppercase bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">4. Branch *</label>
                        <input type="text" name="bank_branch" value="{{ old('bank_branch', $business->bank_branch) }}"
                               placeholder="Andheri MIDC Branch" class="w-full border rounded-lg px-3 py-2 bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $business->bank_name) }}"
                               placeholder="HDFC Bank Ltd" class="w-full border rounded-lg px-3 py-2 bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Merchant UPI VPA ID (For Dynamic QR)</label>
                        <input type="text" name="upi_id" value="{{ old('upi_id', $business->upi_id) }}"
                               placeholder="skfoods@hdfcbank" class="w-full border rounded-lg px-3 py-2 font-mono bg-white">
                    </div>
                </div>
            </div>

            <div class="md:col-span-4">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Invoice Terms & Conditions</label>
                <textarea name="terms_and_conditions" rows="2" class="w-full border rounded-lg px-3 py-2">{{ old('terms_and_conditions', $business->terms_and_conditions) }}</textarea>
            </div>
            <div class="md:col-span-4 flex justify-end pt-2 border-t border-slate-100">
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-sm inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i> Save Business Profile, Logo &amp; Signature
                </button>
            </div>
        </div>
    </form>

    <!-- Section 2: Multi-Bank Accounts Management (Multiple Accounts & Invoice Switcher) -->
    <div id="bank-accounts-section" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6" x-data="{
        showEditModal: false,
        editingAccount: { id: '', bank_name: '', account_name: '', account_number: '', ifsc_code: '', branch: '', upi_id: '', is_default: false },
        openEdit(acc) {
            this.editingAccount = { ...acc };
            this.showEditModal = true;
        }
    }">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 border-b pb-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-building-columns text-indigo-600"></i>
                    2. Multi-Bank Accounts Management
                </h2>
                <p class="text-xs text-slate-500">
                    Manage your saved bank accounts, choose default account, or switch bank on any invoice PDF dynamically.
                </p>
            </div>
        </div>

        <!-- Bank Accounts Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border border-slate-200 rounded-xl overflow-hidden">
                <thead class="bg-slate-100 text-slate-700 uppercase font-bold text-[10px]">
                    <tr>
                        <th class="px-4 py-2.5">Bank Name</th>
                        <th class="px-4 py-2.5">Account Name (Beneficiary)</th>
                        <th class="px-4 py-2.5">Account Number</th>
                        <th class="px-4 py-2.5">IFSC Code & Branch</th>
                        <th class="px-4 py-2.5">UPI ID (VPA)</th>
                        <th class="px-4 py-2.5 text-center">Status</th>
                        <th class="px-4 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($bankAccounts as $acc)
                        <tr class="hover:bg-slate-50 {{ $acc->is_default ? 'bg-indigo-50/30' : '' }}">
                            <td class="px-4 py-3 font-bold text-slate-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-landmark text-slate-400"></i>
                                {{ $acc->bank_name }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-700">{{ $acc->account_name }}</td>
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $acc->account_number }}</td>
                            <td class="px-4 py-3 font-mono text-slate-600">
                                <span class="font-bold text-indigo-700">{{ $acc->ifsc_code }}</span>
                                <div class="text-[11px] text-slate-500 font-sans">{{ $acc->branch ?: 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-emerald-700">{{ $acc->upi_id ?: '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($acc->is_default)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        <i class="fa-solid fa-check mr-0.5"></i> Primary Default
                                    </span>
                                @else
                                    <form action="{{ route('business.bank-accounts.set-default', $acc->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 border border-slate-200">
                                            Set Default
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" @click="openEdit({{ json_encode($acc) }})" class="px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100 rounded-lg">
                                    <i class="fa-solid fa-pen mr-1"></i> Edit
                                </button>
                                <form action="{{ route('business.bank-accounts.destroy', $acc->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete bank account {{ $acc->bank_name }} ({{ $acc->account_number }})?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg">
                                        <i class="fa-solid fa-trash mr-1"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-400">
                                No bank accounts added yet. Use the button above to add your primary bank account (e.g., Bank of Baroda, HDFC, SBI).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Modal: Edit Bank Account -->
        <div x-show="showEditModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl" @click.away="showEditModal = false">
                <div class="flex items-center justify-between border-b pb-3 mb-4">
                    <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square text-amber-600"></i> Edit Bank Account
                    </h3>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form :action="'{{ url('/business/bank-accounts') }}/' + editingAccount.id" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Bank Name *</label>
                        <input type="text" name="bank_name" x-model="editingAccount.bank_name" required class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Account Holder Name (Beneficiary) *</label>
                        <input type="text" name="account_name" x-model="editingAccount.account_name" required class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Account Number *</label>
                            <input type="text" name="account_number" x-model="editingAccount.account_number" required class="w-full border rounded-lg px-3 py-2 font-mono font-bold text-sm bg-white">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">IFSC Code *</label>
                            <input type="text" name="ifsc_code" x-model="editingAccount.ifsc_code" required class="w-full border rounded-lg px-3 py-2 font-mono font-bold uppercase text-sm bg-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Name</label>
                            <input type="text" name="branch" x-model="editingAccount.branch" class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Merchant UPI ID (For Dynamic QR)</label>
                            <input type="text" name="upi_id" x-model="editingAccount.upi_id" class="w-full border rounded-lg px-3 py-2 font-mono text-sm bg-white">
                        </div>
                    </div>
                    <div class="pt-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_default" value="1" x-model="editingAccount.is_default" class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span class="font-bold text-slate-800">Set as Primary Default Bank for Invoices</span>
                        </label>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-3 border-t">
                        <button type="button" @click="showEditModal = false" class="px-4 py-2 border rounded-xl text-slate-600 hover:bg-slate-50 font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl shadow-sm">Update Bank Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
