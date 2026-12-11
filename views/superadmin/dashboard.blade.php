@extends('layouts.superadmin')
@section('title', 'SuperAdmin Control Portal — License, Plans, Gateways, Mail Config & Business Profiles')

@section('content')
<div class="space-y-6" x-data="{
    activeTab: 'license_mgmt',
    mailMailer: '{{ $mailConfig->mail_mailer ?: 'smtp' }}',
    mailHost: '{{ $mailConfig->mail_host ?: 'smtp.gmail.com' }}',
    mailPort: '{{ $mailConfig->mail_port ?: 587 }}',
    mailEncryption: '{{ $mailConfig->mail_encryption ?: 'tls' }}',
    showSmtpPass: false,
    autoKeyPreview: 'TXKT-{{ strtoupper(substr(md5(uniqid()), 0, 4)) }}-{{ strtoupper(substr(md5(rand()), 0, 4)) }}-2026-AUTO',
    applyMailPreset(mailer, host, port, enc) {
        this.mailMailer = mailer;
        this.mailHost = host;
        this.mailPort = port;
        this.mailEncryption = enc;
    },
    async generatePreviewKey() {
        try {
            const res = await fetch('{{ route('superadmin.licenses.preview-key') }}');
            const json = await res.json();
            if (json.license_key) this.autoKeyPreview = json.license_key;
        } catch (e) {}
    }
}">

    <!-- Top KPI Strip -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow">
            <div class="text-xs font-bold uppercase text-slate-400">Business Profiles</div>
            <div class="text-2xl font-black text-white mt-1">{{ $stats['total_businesses'] }}</div>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow">
            <div class="text-xs font-bold uppercase text-emerald-400">Active Licenses</div>
            <div class="text-2xl font-black text-emerald-400 mt-1">{{ $stats['active_licenses'] }}</div>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow">
            <div class="text-xs font-bold uppercase text-rose-400">Expired / Suspended</div>
            <div class="text-2xl font-black text-rose-400 mt-1">{{ $stats['expired_licenses'] }}</div>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow">
            <div class="text-xs font-bold uppercase text-indigo-400">Business Users</div>
            <div class="text-2xl font-black text-indigo-400 mt-1">{{ $stats['total_users'] }}</div>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow">
            <div class="text-xs font-bold uppercase text-amber-400">Subscription MRR</div>
            <div class="text-2xl font-black text-amber-400 mt-1">₹{{ number_format($stats['subscription_mrr'], 2) }}</div>
        </div>
    </div>

    <!-- Strictly Scoped 6-Module Navigation Bar for SuperAdmin -->
    <div class="flex flex-wrap gap-2 bg-slate-900 p-2.5 rounded-2xl border border-slate-800">
        <button @click="activeTab = 'license_mgmt'"
                :class="activeTab === 'license_mgmt' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-shield-halved"></i> 1. License Management
        </button>
        <button @click="activeTab = 'auto_generator'"
                :class="activeTab === 'auto_generator' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles"></i> 2. License Automatic Generator
        </button>
        <button @click="activeTab = 'subscription_plans'"
                :class="activeTab === 'subscription_plans' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-layer-group"></i> 3. Create Subscription Plan
        </button>
        <button @click="activeTab = 'payment_gateways'"
                :class="activeTab === 'payment_gateways' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-credit-card"></i> 4. Payment Gateways (7)
        </button>
        <button @click="activeTab = 'mail_config'"
                :class="activeTab === 'mail_config' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-envelope-open-text"></i> 5. Mail Configuration (SMTP)
        </button>
        <button @click="activeTab = 'business_profiles'"
                :class="activeTab === 'business_profiles' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-building-user"></i> 6. Business User Profiles
        </button>
    </div>

    <!-- =================================================================== -->
    <!-- MODULE 1: LICENSE MANAGEMENT                                        -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'license_mgmt'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">1. Active & Historical Software Licenses</h2>
                <p class="text-xs text-slate-500">Renew, Suspend, Revoke, Re-Key, or Reset Android Hardware Device Locks.</p>
            </div>
            <button @click="activeTab = 'auto_generator'" class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl">
                <i class="fa-solid fa-key mr-1"></i> Open Automatic License Generator
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">License Key</th>
                        <th class="px-4 py-3">Business Name & GSTIN</th>
                        <th class="px-4 py-3">Subscription Plan</th>
                        <th class="px-4 py-3">Status & Expiry</th>
                        <th class="px-4 py-3">Android Devices</th>
                        <th class="px-4 py-3 text-right">License Controls</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($licenses as $lic)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-black text-indigo-700">{{ $lic->license_key }}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $lic->business?->business_name }}</div>
                                <div class="text-xs text-slate-500 font-mono">GSTIN: {{ $lic->business?->gstin ?: 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $lic->plan?->name }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $lic->isValid() ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ strtoupper($lic->status) }} ({{ $lic->daysRemaining() }}d)
                                </span>
                                <div class="text-xs text-slate-400 mt-0.5">Exp: {{ $lic->expires_at->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold">
                                {{ count($lic->activated_android_devices ?? []) }} / {{ $lic->max_android_devices }} Bound
                            </td>
                            <td class="px-4 py-3 text-right space-x-1">
                                <form action="{{ route('superadmin.licenses.update', $lic->id) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="extend">
                                    <input type="hidden" name="extend_days" value="365">
                                    <button class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded text-xs font-bold">+1 Yr</button>
                                </form>
                                <form action="{{ route('superadmin.licenses.update', $lic->id) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="{{ $lic->status === 'active' ? 'suspend' : 'activate' }}">
                                    <button class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded text-xs font-bold">
                                        {{ $lic->status === 'active' ? 'Suspend' : 'Activate' }}
                                    </button>
                                </form>
                                <form action="{{ route('superadmin.licenses.update', $lic->id) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="regenerate_key">
                                    <button class="px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded text-xs font-bold" title="Auto-Regenerate New Key">
                                        Re-Key
                                    </button>
                                </form>
                                <form action="{{ route('superadmin.licenses.update', $lic->id) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="reset_android_devices">
                                    <button class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded text-xs font-semibold">Reset Android</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                                <i class="fa-solid fa-key text-2xl text-slate-300 mb-2 block"></i>
                                No active software licenses issued yet. Use the "Automatic License Generator" or "Register New Business" below.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODULE 2: AUTOMATIC LICENSE KEY GENERATOR                           -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'auto_generator'" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6" style="display: none;">
        <div class="flex flex-wrap items-center justify-between border-b pb-4 gap-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900"><i class="fa-solid fa-wand-magic-sparkles text-indigo-600 mr-2"></i>2. Automatic Software License Key Generator</h2>
                <p class="text-xs text-slate-500">Automatically generate cryptographic `TXKT-XXXX-XXXX-XXXX-XXXX` license keys, bind them to a Business Profile & Subscription Plan, and email via SMTP.</p>
            </div>
            <div class="flex items-center gap-2 bg-slate-900 text-amber-400 px-4 py-2.5 rounded-xl font-mono text-sm font-black">
                <span x-text="autoKeyPreview"></span>
                <button type="button" @click="generatePreviewKey()" class="ml-2 text-xs text-white bg-slate-700 px-2 py-1 rounded hover:bg-slate-600">
                    <i class="fa-solid fa-rotate"></i> Roll Key
                </button>
            </div>
        </div>

        <form action="{{ route('superadmin.licenses.auto-generate') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Select Target Business Profile *</label>
                <select name="business_id" required class="w-full border rounded-xl px-3.5 py-2.5">
                    @forelse($businesses as $b)
                        <option value="{{ $b->id }}">{{ $b->business_name }} (GSTIN: {{ $b->gstin ?: 'N/A' }})</option>
                    @empty
                        <option value="" disabled selected>No businesses registered yet — register one in Section 6 below</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Select Subscription Plan *</label>
                <select name="subscription_plan_id" required class="w-full border rounded-xl px-3.5 py-2.5">
                    @foreach($plans as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} — ₹{{ number_format($p->price_yearly) }}/yr ({{ $p->duration_days }} Days)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Custom Key Prefix (Default: TXKT)</label>
                <input type="text" name="custom_prefix" value="TXKT" maxlength="6" class="w-full border rounded-xl px-3.5 py-2.5 font-mono uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Validity Duration (Days) *</label>
                <input type="number" name="duration_days" value="365" required class="w-full border rounded-xl px-3.5 py-2.5 font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Allowed Business Users *</label>
                <input type="number" name="max_users" value="25" required class="w-full border rounded-xl px-3.5 py-2.5 font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Bound Android Devices *</label>
                <input type="number" name="max_android_devices" value="10" required class="w-full border rounded-xl px-3.5 py-2.5 font-mono">
            </div>

            <div class="md:col-span-3 flex items-center justify-between pt-4 border-t">
                <label class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700">
                    <input type="checkbox" name="send_license_email" value="1" checked>
                    <span>Automatically send generated License Key to Business Admin via Outbound SMTP Email</span>
                </label>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-black rounded-xl shadow">
                    <i class="fa-solid fa-bolt mr-1.5"></i> Auto-Generate & Activate License Key Now
                </button>
            </div>
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- MODULE 3: CREATE & MANAGE SUBSCRIPTION PLANS                        -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'subscription_plans'" class="space-y-6" style="display: none;">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($plans as $plan)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded text-xs font-mono font-bold bg-indigo-50 text-indigo-700">{{ $plan->code }}</span>
                            <span class="text-xs font-bold text-emerald-600">{{ $plan->duration_days }} Days</span>
                        </div>
                        <h3 class="text-lg font-black text-slate-900 mt-2">{{ $plan->name }}</h3>
                        <p class="text-xs text-slate-500 mt-1">{{ $plan->description }}</p>
                        <div class="mt-4 flex items-baseline gap-2">
                            <span class="text-2xl font-black text-slate-900">₹{{ number_format($plan->price_yearly) }}</span>
                            <span class="text-xs text-slate-400">/ year (₹{{ number_format($plan->price_monthly) }}/mo)</span>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t text-xs text-slate-600 space-y-1">
                        <div>• Max Users: <strong>{{ $plan->max_users }}</strong> | Max Invoices/Mo: <strong>{{ number_format($plan->max_invoices_per_month) }}</strong></div>
                        <div>• Web Access: <strong>Yes</strong> | Android App Access: <strong>{{ $plan->android_app_access ? 'Yes' : 'No' }}</strong></div>
                    </div>
                </div>
            @endforeach
        </div>

        <form action="{{ route('superadmin.plans.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4 text-sm">
            @csrf
            <h3 class="text-lg font-bold text-slate-900 border-b pb-2"><i class="fa-solid fa-plus-circle text-indigo-600 mr-1.5"></i>Create / Update Subscription Plan</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Plan Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Corporate Multi-GSTIN Unlimited" class="w-full border rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Plan Code *</label>
                    <input type="text" name="code" required placeholder="CORP_UNLIMITED" class="w-full border rounded-xl px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Duration (Days) *</label>
                    <input type="number" name="duration_days" value="365" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Monthly Price (₹) *</label>
                    <input type="number" step="0.01" name="price_monthly" value="3999" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Yearly Price (₹) *</label>
                    <input type="number" step="0.01" name="price_yearly" value="39999" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Staff Users *</label>
                    <input type="number" name="max_users" value="50" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Invoices / Month *</label>
                    <input type="number" name="max_invoices_per_month" value="100000" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Inventory Products *</label>
                    <input type="number" name="max_products" value="100000" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Plan Description</label>
                    <input type="text" name="description" placeholder="Includes Multi-Branch GSTIN, Web + Android App, 7 Gateways & 7 Invoice Themes" class="w-full border rounded-xl px-3 py-2">
                </div>
            </div>
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl">
                    Save Subscription Plan
                </button>
            </div>
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- MODULE 4: PAYMENT GATEWAY CONFIGURATION (7 INDIAN GATEWAYS)         -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'payment_gateways'" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4" style="display: none;">
        <div>
            <h2 class="text-lg font-bold text-slate-900"><i class="fa-solid fa-credit-card text-emerald-600 mr-2"></i>4. SuperAdmin Payment Gateways Configuration</h2>
            <p class="text-xs text-slate-500">Manage Razorpay PG, BHIM UPI (NPCI Standard Compliant QR & Intent) & NEFT/RTGS/IMPS Bank Transfer.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($supportedGateways as $gwKey => $gwLabel)
                @php $cfg = $globalGateways[$gwKey] ?? null; @endphp
                <form action="{{ route('superadmin.payment-gateways.update') }}" method="POST"
                      class="p-4 rounded-xl border {{ $cfg?->is_enabled ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200' }} space-y-3">
                    @csrf
                    <input type="hidden" name="gateway_name" value="{{ $gwKey }}">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-bold text-sm text-slate-900">{{ $gwLabel }}</span>
                            <span class="ml-2 px-2 py-0.5 text-[10px] rounded font-bold uppercase {{ $cfg?->is_enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $cfg?->is_enabled ? 'Enabled' : 'Disabled' }}
                            </span>
                        </div>
                        <select name="environment" class="text-xs border rounded px-2 py-1">
                            <option value="sandbox" @selected(($cfg?->environment ?? 'sandbox') === 'sandbox')>Sandbox / UAT</option>
                            <option value="production" @selected(($cfg?->environment ?? '') === 'production')>Production Live</option>
                        </select>
                    </div>

                    @if($gwKey === 'bank_transfer')
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Account Name *</label>
                                <input type="text" name="bank_account_name" value="{{ $cfg?->bank_account_name }}" placeholder="Account Holder Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Account Number *</label>
                                <input type="text" name="bank_account_number" value="{{ $cfg?->bank_account_number ?: $cfg?->key_id_or_merchant_id }}" placeholder="Account Number" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">IFSC Code *</label>
                                <input type="text" name="bank_ifsc_code" value="{{ $cfg?->bank_ifsc_code }}" placeholder="IFSC Code" class="w-full border rounded px-2.5 py-1.5 font-mono uppercase">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Branch *</label>
                                <input type="text" name="bank_branch" value="{{ $cfg?->bank_branch }}" placeholder="Branch Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block text-slate-500 mb-1">Key ID / Merchant ID / App ID</label>
                                <input type="text" name="key_id_or_merchant_id" value="{{ $cfg?->key_id_or_merchant_id }}" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">Secret Key / Salt Key / Token</label>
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
                                <span>Default</span>
                            </label>
                        </div>
                        <button type="submit" class="px-3.5 py-1.5 bg-slate-900 text-white text-xs font-bold rounded-lg hover:bg-slate-800">
                            Save {{ ucfirst(str_replace('_', ' ', $gwKey)) }}
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODULE 6: BUSINESS USER PROFILES & STATUTORY IDENTIFIERS            -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'business_profiles'" class="space-y-6" style="display: none;">
        <!-- Create New Business User Profile + Auto License -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900 border-b pb-3 mb-4">
                <i class="fa-solid fa-user-plus text-indigo-600 mr-2"></i>Create New Business User Profile (With GSTIN, FSSAI, DUNS, IEC, PAN, CIN & Auto-License)
            </h2>
            <form action="{{ route('superadmin.tenants.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Business Legal Name *</label>
                    <input type="text" name="business_name" required class="w-full border rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Admin User Full Name *</label>
                    <input type="text" name="admin_name" required placeholder="Managing Director Name" class="w-full border rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Subscription Plan *</label>
                    <select name="subscription_plan_id" required class="w-full border rounded-xl px-3 py-2">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} (₹{{ number_format($plan->price_yearly) }}/yr)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Business Admin Email *</label>
                    <input type="email" name="email" required class="w-full border rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Mobile / WhatsApp *</label>
                    <input type="text" name="phone" required class="w-full border rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Admin Login Password *</label>
                    <input type="text" name="admin_password" value="Admin@123" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">GSTIN (15-Digit)</label>
                    <input type="text" name="gstin" class="w-full border rounded-xl px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">PAN Card Number</label>
                    <input type="text" name="pan_number" class="w-full border rounded-xl px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">CIN Number</label>
                    <input type="text" name="cin_number" class="w-full border rounded-xl px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">FSSAI Food License</label>
                    <input type="text" name="fssai_license" class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">D-U-N-S Number</label>
                    <input type="text" name="duns_number" class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">IEC Code</label>
                    <input type="text" name="iec_code" class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">State Code *</label>
                    <select name="state_code" class="w-full border rounded-xl px-3 py-2">
                        @foreach($states as $code => $name)
                            <option value="{{ $code }}" @selected($code === '27')>{{ $code }} - {{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">City & Pincode *</label>
                    <div class="flex gap-2">
                        <input type="text" name="city" value="Mumbai" required class="w-1/2 border rounded-xl px-3 py-2">
                        <input type="text" name="pincode" value="400001" required class="w-1/2 border rounded-xl px-3 py-2 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Registered Address *</label>
                    <input type="text" name="address_line1" value="Corporate Industrial Park" required class="w-full border rounded-xl px-3 py-2">
                </div>
                <div class="md:col-span-4 flex justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow">
                        Create Business User Profile & Auto-Generate License Key
                    </button>
                </div>
            </form>
        </div>

        <!-- Existing Business User Profiles Editable Cards -->
        @forelse($businesses as $biz)
            <form action="{{ route('superadmin.business-profile.update', $biz->id) }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4 text-sm">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-center justify-between border-b pb-3 gap-2">
                    <div>
                        <span class="text-xs font-bold uppercase text-indigo-600">Business Profile ID #{{ $biz->id }}</span>
                        <h3 class="text-lg font-black text-slate-900">{{ $biz->business_name }}</h3>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl">
                        Update Business Profile & Credentials
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Business Name</label>
                        <input type="text" name="business_name" value="{{ $biz->business_name }}" class="w-full border rounded-lg px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Admin Email</label>
                        <input type="email" name="email" value="{{ $biz->email }}" class="w-full border rounded-lg px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ $biz->phone }}" class="w-full border rounded-lg px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Reset Admin Password (Optional)</label>
                        <input type="text" name="reset_password" placeholder="Leave blank to keep" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">GSTIN</label>
                        <input type="text" name="gstin" value="{{ $biz->gstin }}" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">PAN Card No</label>
                        <input type="text" name="pan_number" value="{{ $biz->pan_number }}" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">CIN Number</label>
                        <input type="text" name="cin_number" value="{{ $biz->cin_number }}" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">FSSAI License</label>
                        <input type="text" name="fssai_license" value="{{ $biz->fssai_license }}" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">D-U-N-S Number</label>
                        <input type="text" name="duns_number" value="{{ $biz->duns_number }}" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">IEC Code</label>
                        <input type="text" name="iec_code" value="{{ $biz->iec_code }}" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">City & Pincode</label>
                        <div class="flex gap-1">
                            <input type="text" name="city" value="{{ $biz->city }}" class="w-1/2 border rounded-lg px-2 py-1.5">
                            <input type="text" name="pincode" value="{{ $biz->pincode }}" class="w-1/2 border rounded-lg px-2 py-1.5 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Address & State ({{ $biz->state_code }})</label>
                        <input type="hidden" name="state_code" value="{{ $biz->state_code }}">
                        <input type="text" name="address_line1" value="{{ $biz->address_line1 }}" class="w-full border rounded-lg px-3 py-1.5">
                    </div>
                </div>
            </form>
        @empty
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-500">
                <i class="fa-solid fa-building text-3xl text-slate-300 mb-2 block"></i>
                <p class="font-bold text-slate-700">No Business Profiles Created Yet</p>
                <p class="text-xs text-slate-400 mt-1">Use the "Register New Business User & Assign License" form above to create your first business profile.</p>
            </div>
        @endforelse
    </div>

    <!-- =================================================================== -->
    <!-- MODULE 5: SUPERADMIN MAIL CONFIGURATION (SMTP & TRANSACTIONAL MAIL) -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'mail_config'" class="space-y-6" style="display: none;">
        <form action="{{ route('superadmin.mail.update') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-sm">
            @csrf
            <div class="flex flex-wrap items-center justify-between border-b pb-4 gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-slate-900">
                            <i class="fa-solid fa-envelope-circle-check text-indigo-600 mr-1.5"></i>5. SuperAdmin Mail Server Configuration (SMTP / Transactional Email)
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ ($mailConfig->mail_enabled ?? true) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ ($mailConfig->mail_enabled ?? true) ? 'SMTP ACTIVE' : 'DISABLED' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Configure Outbound SMTP Host, Port, TLS/SSL Encryption, Sender Identity, and Automatic License/Invoice Email Dispatch.</p>
                </div>
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Mail Configuration
                </button>
            </div>

            <!-- One-Click SMTP Provider Presets -->
            <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase text-slate-500"><i class="fa-solid fa-wand-magic-sparkles text-indigo-600 mr-1"></i> Quick SMTP Provider Presets:</span>
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="applyMailPreset('smtp', 'smtp.gmail.com', 587, 'tls')"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 text-xs font-bold text-slate-700">
                        <i class="fa-brands fa-google text-rose-500 mr-1"></i> Gmail / Google Workspace (587 TLS)
                    </button>
                    <button type="button" @click="applyMailPreset('smtp', 'smtp.zoho.in', 465, 'ssl')"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 text-xs font-bold text-slate-700">
                        <i class="fa-solid fa-envelope text-amber-600 mr-1"></i> Zoho Mail India (465 SSL)
                    </button>
                    <button type="button" @click="applyMailPreset('smtp', 'smtp.office365.com', 587, 'tls')"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 text-xs font-bold text-slate-700">
                        <i class="fa-brands fa-microsoft text-sky-600 mr-1"></i> Microsoft 365 / Outlook (587 TLS)
                    </button>
                    <button type="button" @click="applyMailPreset('ses', 'email-smtp.ap-south-1.amazonaws.com', 587, 'tls')"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 text-xs font-bold text-slate-700">
                        <i class="fa-brands fa-aws text-orange-500 mr-1"></i> Amazon SES Mumbai (587 TLS)
                    </button>
                    <button type="button" @click="applyMailPreset('smtp', 'smtp.hostinger.com', 465, 'ssl')"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 text-xs font-bold text-slate-700">
                        <i class="fa-solid fa-server text-indigo-600 mr-1"></i> Hostinger / cPanel (465 SSL)
                    </button>
                </div>
            </div>

            <!-- SMTP Server & Authentication Fields -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Mail Driver / Mailer *</label>
                    <select name="mail_mailer" x-model="mailMailer" class="w-full border rounded-xl px-3 py-2 text-xs font-semibold">
                        <option value="smtp">SMTP Server (Recommended)</option>
                        <option value="ses">Amazon SES (Simple Email Service)</option>
                        <option value="postmark">Postmark Transactional</option>
                        <option value="mailgun">Mailgun API / SMTP</option>
                        <option value="sendmail">Linux Sendmail Binary</option>
                        <option value="log">Local Log Driver (Testing)</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">SMTP Host Server *</label>
                    <input type="text" name="mail_host" x-model="mailHost" required placeholder="e.g. smtp.gmail.com or smtp.zoho.in"
                           class="w-full border rounded-xl px-3.5 py-2 font-mono text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">SMTP Port *</label>
                        <input type="number" name="mail_port" x-model="mailPort" required placeholder="587"
                               class="w-full border rounded-xl px-3 py-2 font-mono text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Encryption *</label>
                        <select name="mail_encryption" x-model="mailEncryption" class="w-full border rounded-xl px-2.5 py-2 text-xs font-mono uppercase">
                            <option value="tls">TLS (Port 587)</option>
                            <option value="ssl">SSL (Port 465)</option>
                            <option value="none">NONE (Port 25)</option>
                        </select>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">SMTP Username / Login Email</label>
                    <input type="text" name="mail_username" value="{{ $mailConfig->mail_username }}" placeholder="e.g. care.mondique@gmail.com or AKIAIOSFODNN7EXAMPLE"
                           class="w-full border rounded-xl px-3.5 py-2 font-mono text-xs">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">SMTP Password / App Password</label>
                    <div class="relative">
                        <input :type="showSmtpPass ? 'text' : 'password'" name="mail_password" value="{{ $mailConfig->mail_password }}"
                               placeholder="Enter 16-digit App Password or SMTP Secret"
                               class="w-full border rounded-xl px-3.5 py-2 pr-16 font-mono text-xs">
                        <button type="button" @click="showSmtpPass = !showSmtpPass"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-indigo-600 hover:underline">
                            <span x-text="showSmtpPass ? 'Hide' : 'Show'"></span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">From Email Address *</label>
                    <input type="email" name="mail_from_address" value="{{ $mailConfig->mail_from_address ?: 'care.mondique@gmail.com' }}" required
                           class="w-full border rounded-xl px-3.5 py-2 font-mono text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">From Sender Name *</label>
                    <input type="text" name="mail_from_name" value="{{ $mailConfig->mail_from_name ?: 'Mondique ERP & License Desk' }}" required
                           class="w-full border rounded-xl px-3.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Reply-To Email Address</label>
                    <input type="email" name="mail_reply_to_address" value="{{ $mailConfig->mail_reply_to_address ?: 'care.mondique@gmail.com' }}"
                           class="w-full border rounded-xl px-3.5 py-2 font-mono text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">CC SuperAdmin Audit Email</label>
                    <input type="email" name="mail_cc_admin_address" value="{{ $mailConfig->mail_cc_admin_address }}" placeholder="care.mondique@gmail.com"
                           class="w-full border rounded-xl px-3.5 py-2 font-mono text-xs">
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Global Email Footer Signature (Appended to License & System Emails)</label>
                    <textarea name="mail_footer_signature" rows="2" class="w-full border rounded-xl px-3.5 py-2 text-xs font-mono">{{ $mailConfig->mail_footer_signature ?: "Warm Regards,\nMondique Enterprise GST & License Compliance Team\nSupport: care.mondique@gmail.com" }}</textarea>
                </div>
            </div>

            <!-- Mail Automation Checkboxes -->
            <div class="flex flex-wrap gap-6 pt-3 border-t text-xs font-bold text-slate-700">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="mail_enabled" value="1" @checked($mailConfig->mail_enabled ?? true)>
                    <span>Enable Outbound SMTP Email Engine</span>
                </label>
                <label class="inline-flex items-center gap-2 text-indigo-700">
                    <input type="checkbox" name="mail_send_on_license_issue" value="1" @checked($mailConfig->mail_send_on_license_issue ?? true)>
                    <span>Auto-Email License Key & Credentials When Provisioning / Renewing Business Users</span>
                </label>
                <label class="inline-flex items-center gap-2 text-emerald-700">
                    <input type="checkbox" name="mail_send_on_invoice" value="1" @checked($mailConfig->mail_send_on_invoice ?? true)>
                    <span>Allow Business Users to Email GST Tax Invoices & Payment Receipts</span>
                </label>
            </div>
        </form>

        <!-- Test SMTP Email Dispatch & Recent Email Logs -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form action="{{ route('superadmin.mail.test') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-sm shadow-sm">
                @csrf
                <h3 class="font-bold text-slate-900 border-b pb-2">
                    <i class="fa-solid fa-paper-plane text-indigo-600 mr-1.5"></i>Send Test SMTP / License Email
                </h3>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Recipient Email Address *</label>
                    <input type="email" name="recipient_email" value="{{ $businesses->first()?->email ?: 'care.mondique@gmail.com' }}" required
                           class="w-full border rounded-xl px-3 py-2 font-mono text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Email Subject *</label>
                    <input type="text" name="subject" value="TaxKrit SMTP Configuration Verification & License Status" required
                           class="w-full border rounded-xl px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Email Message Body *</label>
                    <textarea name="message" rows="3" required class="w-full border rounded-xl px-3 py-2 text-xs">Hello from TaxKrit SuperAdmin Control Portal! Your SMTP Mail Configuration is verified and ready to deliver Software License Keys, Subscription Alerts, and GST Tax Invoices.</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow">
                    <i class="fa-solid fa-envelope mr-1.5"></i> Send Test Email Now
                </button>
            </form>

            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-slate-900"><i class="fa-solid fa-clock-rotate-left text-slate-500 mr-1.5"></i>Recent Outbound SMTP Email Logs</h3>
                    <span class="text-xs font-mono text-slate-500">Host: {{ $mailConfig->mail_host ?: 'smtp.gmail.com' }}:{{ $mailConfig->mail_port ?: 587 }}</span>
                </div>
                <div class="overflow-x-auto max-h-64">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                            <tr>
                                <th class="p-2.5">Recipient Email</th>
                                <th class="p-2.5">Subject / Event</th>
                                <th class="p-2.5">SMTP Server</th>
                                <th class="p-2.5">Status</th>
                                <th class="p-2.5">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($emailLogs ?? [] as $eLog)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-2.5 font-mono font-bold text-indigo-700">{{ $eLog->recipient }}</td>
                                    <td class="p-2.5 font-medium text-slate-800">{{ $eLog->template_or_event }}</td>
                                    <td class="p-2.5 font-mono text-slate-500">
                                        {{ $eLog->provider_response['host'] ?? ($mailConfig->mail_host ?: 'smtp') }}:{{ $eLog->provider_response['port'] ?? 587 }}
                                    </td>
                                    <td class="p-2.5">
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold uppercase text-[10px]">
                                            {{ $eLog->status }}
                                        </span>
                                    </td>
                                    <td class="p-2.5 text-slate-400">{{ $eLog->created_at }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-6 text-center text-slate-400">
                                        No outbound emails logged yet. Use the "Send Test Email Now" form on the left to test your SMTP configuration.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer: Developed by Mondique Solutions -->
    <footer class="mt-8 pt-4 border-t border-slate-200 text-center no-print">
        <p class="text-xs text-slate-400">
            &copy; {{ date('Y') }} <strong class="text-slate-500">TaxKrit GST ERP</strong> &nbsp;•&nbsp; Developed by
            <a href="https://mondique.in" target="_blank" class="text-indigo-500 hover:underline font-semibold">Mondique Solutions (OPC) Private Limited</a>
            &nbsp;•&nbsp; <span class="italic">SIMPLIFY TAX. EMPOWER TOMORROW.</span>
        </p>
    </footer>

</div>
@endsection
