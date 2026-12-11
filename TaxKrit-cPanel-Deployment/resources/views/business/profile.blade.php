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

            <!-- Uploads: Logo, Authorized Signatory, PAN Card Copy -->
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Business Logo (PNG/JPG)</label>
                <input type="file" name="logo" accept="image/*" class="w-full border rounded-lg px-3 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Authorized Signatory Stamp</label>
                <input type="file" name="signature" accept="image/*" class="w-full border rounded-lg px-3 py-1.5 text-xs">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">PAN Card / Certificate Upload (PDF/Image)</label>
                <input type="file" name="pan_card_attachment" class="w-full border rounded-lg px-3 py-1.5 text-xs">
            </div>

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
                <select name="state_code" class="w-full border rounded-lg px-3 py-2">
                    @foreach($states as $code => $stateName)
                        <option value="{{ $code }}" @selected($business->state_code === $code)>{{ $code }} - {{ $stateName }}</option>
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

            <!-- Dedicated NEFT / RTGS / IMPS Bank Account Settings Block -->
            <div class="md:col-span-4 bg-emerald-50/60 p-4 rounded-xl border border-emerald-200 space-y-3">
                <div class="text-xs font-black uppercase text-emerald-900">
                    <i class="fa-solid fa-building-columns mr-1.5"></i>NEFT / RTGS / IMPS Bank Account Settings (Account Name, Account Number, IFSC Code, Branch)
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
        </div>
    </form>

    <!-- Section 2: 7 Indian Payment Gateways Configuration (Stripe Removed) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-lg font-bold text-slate-800 mb-1"><i class="fa-solid fa-credit-card text-emerald-600 mr-2"></i>2. Multi-Payment Gateway Integrations (7 Gateways — Stripe Removed)</h2>
        <p class="text-xs text-slate-500 mb-4">Configure Razorpay PG, BHIM UPI, NEFT/RTGS/IMPS Bank Transfer.</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($supportedGateways as $gwKey => $gwLabel)
                @php $cfg = $gatewayConfigs[$gwKey] ?? null; @endphp
                <form action="{{ route('business.gateways.update') }}" method="POST" class="p-4 rounded-xl border {{ $cfg?->is_enabled ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200' }} space-y-3">
                    @csrf
                    <input type="hidden" name="gateway_name" value="{{ $gwKey }}">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-bold text-sm text-slate-900">{{ $gwLabel }}</span>
                            <span class="ml-2 px-2 py-0.5 text-[10px] rounded font-semibold uppercase {{ $cfg?->is_enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $cfg?->is_enabled ? 'Enabled' : 'Disabled' }}
                            </span>
                        </div>
                        <select name="environment" class="text-xs border rounded px-2 py-1">
                            <option value="sandbox" @selected(($cfg?->environment ?? 'sandbox') === 'sandbox')>Sandbox / UAT</option>
                            <option value="production" @selected(($cfg?->environment ?? '') === 'production')>Production Live</option>
                        </select>
                    </div>

                    @if($gwKey === 'bank_transfer')
                        <!-- Explicit 4-Field NEFT / RTGS / IMPS Account Settings -->
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Account Name *</label>
                                <input type="text" name="bank_account_name" value="{{ $cfg?->bank_account_name ?: $business->bank_account_name }}" placeholder="Account Holder Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Account Number *</label>
                                <input type="text" name="bank_account_number" value="{{ $cfg?->bank_account_number ?: $business->bank_account_number }}" placeholder="Account Number" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">IFSC Code *</label>
                                <input type="text" name="bank_ifsc_code" value="{{ $cfg?->bank_ifsc_code ?: $business->bank_ifsc_code }}" placeholder="IFSC Code" class="w-full border rounded px-2.5 py-1.5 font-mono uppercase">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Branch *</label>
                                <input type="text" name="bank_branch" value="{{ $cfg?->bank_branch ?: $business->bank_branch }}" placeholder="Branch Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block text-slate-500 mb-1">{{ $gwKey === 'upi_qr' ? 'Merchant UPI VPA ID' : 'Key ID / Merchant ID / App ID' }}</label>
                                <input type="text" name="key_id_or_merchant_id" value="{{ $cfg?->key_id_or_merchant_id }}" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">Key Secret / Salt Key / Token</label>
                                <input type="password" name="key_secret_or_salt" placeholder="••••••••••••" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-4 text-xs">
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="is_enabled" value="1" @checked($cfg?->is_enabled)>
                                <span>Enable Gateway</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="is_default" value="1" @checked($cfg?->is_default)>
                                <span>Set Default</span>
                            </label>
                        </div>
                        <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg hover:bg-slate-800">
                            Update {{ ucfirst(str_replace('_', ' ', $gwKey)) }}
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
