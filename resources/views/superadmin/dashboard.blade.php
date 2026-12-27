@extends('layouts.superadmin')
@section('title', 'SuperAdmin Control Portal — License, Plans, Gateways, Mail Config & Business Profiles')

@section('content')
<div class="space-y-6" x-data="{
    activeTab: '{{ request('tab', session('active_tab', ($pendingVerificationCount > 0 ? 'payment_verification' : 'license_mgmt'))) }}',
    mailMailer: '{{ $mailConfig->mail_mailer ?: 'smtp' }}',
    mailHost: '{{ $mailConfig->mail_host ?: 'smtp.gmail.com' }}',
    mailPort: '{{ $mailConfig->mail_port ?: 587 }}',
    mailEncryption: '{{ $mailConfig->mail_encryption ?: 'tls' }}',
    showSmtpPass: false,
    autoKeyPreview: 'TXKT-{{ strtoupper(substr(md5(uniqid()), 0, 4)) }}-{{ strtoupper(substr(md5(rand()), 0, 4)) }}-2026-AUTO',
    selectedTargetBiz: '{{ $businesses->first()?->id ?? '' }}',
    paymentStatus: 'checking',
    paymentDetails: null,
    isFetchingPayment: false,
    manualTxnId: '',
    async fetchPaymentForBiz(bizId) {
        if (!bizId) return;
        this.selectedTargetBiz = bizId;
        this.isFetchingPayment = true;
        this.paymentDetails = null;
        this.paymentStatus = 'checking';
        try {
            const res = await fetch('{{ url('/superadmin/businesses') }}/' + bizId + '/fetch-payment');
            const data = await res.json();
            if (data.status === 'success' && data.found) {
                this.paymentStatus = 'found';
                this.paymentDetails = data.payment;
                this.manualTxnId = data.payment.transaction_id;
            } else {
                this.paymentStatus = 'not_found';
                this.paymentDetails = null;
            }
        } catch (e) {
            this.paymentStatus = 'not_found';
        } finally {
            this.isFetchingPayment = false;
        }
    },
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
    <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow">
            <div class="text-xs font-bold uppercase text-slate-400">Business Profiles</div>
            <div class="text-2xl font-black text-white mt-1">{{ $stats['total_businesses'] }}</div>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow cursor-pointer hover:border-amber-500/50 transition" @click="activeTab = 'payment_verification'">
            <div class="text-xs font-bold uppercase text-amber-400 flex items-center justify-between">
                <span>Hold / Verification</span>
                <i class="fa-solid fa-clock-rotate-left text-[11px]"></i>
            </div>
            <div class="text-2xl font-black text-amber-400 mt-1 flex items-center gap-1.5">
                <span>{{ $pendingVerificationCount }}</span>
                @if($pendingVerificationCount > 0)
                    <span class="text-[9px] px-1.5 py-0.5 rounded-full bg-rose-500 text-white font-bold animate-pulse">ACTION</span>
                @endif
            </div>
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

    <!-- Strictly Scoped SuperAdmin Navigation Bar -->
    <div class="flex flex-wrap gap-2 bg-slate-900 p-2.5 rounded-2xl border border-slate-800">
        <button @click="activeTab = 'payment_verification'"
                :class="activeTab === 'payment_verification' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left"></i> Payment Verification & Hold Desk
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $pendingVerificationCount > 0 ? 'bg-rose-500 text-white animate-pulse' : 'bg-slate-800 text-slate-400' }}">
                {{ $pendingVerificationCount }}
            </span>
        </button>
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
        <button @click="activeTab = 'legal_policies'"
                :class="activeTab === 'legal_policies' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2">
            <i class="fa-solid fa-scale-balanced"></i> 7. Legal &amp; Policies
        </button>
    </div>

    <!-- =================================================================== -->
    <!-- PAYMENT VERIFICATION & LICENSE HOLD DESK (OFFLINE UPI / NEFT QUEUE) -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'payment_verification'" class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-black text-slate-900">
                            <i class="fa-solid fa-clock-rotate-left text-amber-600 mr-1.5"></i>Offline Payment Verification & License Hold Desk
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black {{ $pendingVerificationCount > 0 ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600' }}">
                            {{ $pendingVerificationCount }} PENDING
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Verify incoming BHIM UPI / QR and Bank Transfer (NEFT/RTGS/IMPS) UTR numbers against your bank statement and approve licenses with 1 click.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-900 text-slate-300 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="p-3.5">Business & Contact</th>
                            <th class="p-3.5">Plan & Order</th>
                            <th class="p-3.5">Amount Paid</th>
                            <th class="p-3.5">Payment Mode</th>
                            <th class="p-3.5">UTR / Txn Ref Number</th>
                            <th class="p-3.5">Submitted On</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5 text-right">Approval Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($pendingPayments as $p)
                            @php
                                $biz = $p->business;
                                $adminUser = $biz?->users?->where('role', 'business_admin')->first() ?? $biz?->users?->first();
                                $cleanPhone = preg_replace('/[^0-9]/', '', $adminUser?->phone ?? $biz?->phone ?? '');
                                if (strlen($cleanPhone) === 10) { $cleanPhone = '91' . $cleanPhone; }
                                $lic = $biz?->licenses?->first();
                                $planName = $lic?->plan?->name ?? 'Subscription';
                                $waApprovalMsg = "Hello " . ($adminUser?->name ?? $biz?->business_name) . ",\nYour subscription payment of ₹" . number_format($p->amount, 2) . " (UTR: {$p->gateway_transaction_id}) for TaxKrit GST ERP has been APPROVED!\nYour software license is now ACTIVE.\nLogin at: https://taxkritbilling.com/login";
                                $waLink = "https://wa.me/{$cleanPhone}?text=" . rawurlencode($waApprovalMsg);
                            @endphp
                            <tr class="hover:bg-amber-50/40 transition">
                                <td class="p-3.5">
                                    <div class="font-black text-slate-900 text-sm">{{ $biz?->business_name ?? 'Business Profile #' . $p->business_id }}</div>
                                    <div class="text-slate-500 flex items-center gap-2 mt-0.5">
                                        <span><i class="fa-solid fa-user text-indigo-500 mr-1"></i>{{ $adminUser?->name ?? 'Admin' }}</span>
                                        <span>&bull;</span>
                                        <span><i class="fa-solid fa-phone text-emerald-500 mr-1"></i>{{ $adminUser?->phone ?? $biz?->phone }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                        {{ $adminUser?->email ?? $biz?->email }} | GSTIN: {{ $biz?->gstin ?: 'Unregistered' }}
                                    </div>
                                </td>
                                <td class="p-3.5">
                                    <span class="font-bold text-slate-800">{{ $planName }}</span>
                                    <div class="text-[11px] text-indigo-600 font-semibold">{{ $p->payment_number }}</div>
                                </td>
                                <td class="p-3.5">
                                    <div class="text-base font-black text-emerald-700">₹{{ number_format($p->amount, 2) }}</div>
                                </td>
                                <td class="p-3.5">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold uppercase {{ in_array($p->payment_mode, ['bhim_upi', 'upi_qr']) ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'bg-purple-100 text-purple-800 border border-purple-200' }}">
                                        {{ in_array($p->payment_mode, ['bhim_upi', 'upi_qr']) ? 'BHIM UPI QR' : 'Bank Transfer' }}
                                    </span>
                                </td>
                                <td class="p-3.5">
                                    <div class="inline-block px-3 py-1.5 rounded-lg bg-slate-900 text-amber-300 font-mono font-black text-xs tracking-wider border border-slate-700 shadow-sm select-all">
                                        {{ $p->gateway_transaction_id }}
                                    </div>
                                </td>
                                <td class="p-3.5 text-slate-600 font-medium whitespace-nowrap">
                                    {{ $p->created_at?->format('d-M-Y H:i') ?? 'Recent' }}
                                </td>
                                <td class="p-3.5">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-300">
                                        <i class="fa-solid fa-circle-exclamation text-amber-600"></i>
                                        ON HOLD
                                    </span>
                                </td>
                                <td class="p-3.5 text-right whitespace-nowrap space-x-1.5">
                                    {{-- 1-Click Approve Button --}}
                                    <form action="{{ route('superadmin.payments.approve', $p->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Confirm payment approval of ₹{{ number_format($p->amount, 2) }} (UTR: {{ $p->gateway_transaction_id }}) for {{ addslashes($biz?->business_name) }}? This will instantly activate their Software License.')">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs rounded-xl shadow transition inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-check"></i> Approve & Activate
                                        </button>
                                    </form>

                                    {{-- Download Subscription GST Invoice Button --}}
                                    <a href="{{ route('superadmin.payments.invoice', $p->id) }}" target="_blank" class="px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 font-bold text-xs rounded-xl border border-indigo-300 transition inline-flex items-center gap-1" title="Download Official GST Tax Invoice for Subscription">
                                        <i class="fa-solid fa-file-invoice text-indigo-600"></i> GST Invoice
                                    </a>

                                    {{-- WhatsApp Client Link --}}
                                    @if(!empty($cleanPhone))
                                        <a href="{{ $waLink }}" target="_blank" class="px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs rounded-xl border border-emerald-300 transition inline-flex items-center gap-1">
                                            <i class="fa-brands fa-whatsapp text-emerald-600"></i> Chat
                                        </a>
                                    @endif

                                    {{-- Reject Button --}}
                                    <form action="{{ route('superadmin.payments.reject', $p->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to REJECT this payment (UTR: {{ $p->gateway_transaction_id }})?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs rounded-xl border border-rose-200 transition inline-flex items-center gap-1">
                                            <i class="fa-solid fa-xmark"></i> Reject
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-12 text-center text-slate-400">
                                    <i class="fa-solid fa-circle-check text-4xl text-emerald-400 mb-2 block"></i>
                                    <p class="font-bold text-slate-700 text-sm">No Pending Payment Verifications</p>
                                    <p class="text-xs text-slate-400 mt-1">All offline payments (BHIM UPI / Bank Transfer) have been approved and activated.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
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
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $lic->status === 'pending_approval' ? 'bg-amber-100 text-amber-900 border border-amber-300' : ($lic->isValid() ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800') }}">
                                    {{ $lic->status === 'pending_approval' ? 'HOLD (UTR PENDING)' : strtoupper($lic->status) }} ({{ $lic->daysRemaining() }}d)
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
                                    <button class="px-2.5 py-1 {{ $lic->status === 'pending_approval' ? 'bg-emerald-600 text-white shadow hover:bg-emerald-700' : 'bg-amber-50 text-amber-700 border border-amber-200' }} rounded text-xs font-bold">
                                        {{ $lic->status === 'pending_approval' ? 'Approve & Activate' : ($lic->status === 'active' ? 'Suspend' : 'Activate') }}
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

        <form action="{{ route('superadmin.licenses.auto-generate') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm" x-init="fetchPaymentForBiz(selectedTargetBiz)">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Select Target Business Profile *</label>
                <select name="business_id" x-model="selectedTargetBiz" @change="fetchPaymentForBiz($event.target.value)" required class="w-full border rounded-xl px-3.5 py-2.5">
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

            {{-- Mandatory Payment Verification & Fetching Card --}}
            <div class="md:col-span-3 p-4 rounded-xl border"
                 :class="paymentStatus === 'found' ? 'border-emerald-300 bg-emerald-50/40' : 'border-amber-300 bg-amber-50/40'">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid" :class="paymentStatus === 'found' ? 'fa-circle-check text-emerald-600 text-base' : 'fa-triangle-exclamation text-amber-600 text-base'"></i>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-800">Payment Gateway Verification (Required for License Generation)</span>
                    </div>
                    <button type="button" @click="fetchPaymentForBiz(selectedTargetBiz)"
                            :disabled="isFetchingPayment || !selectedTargetBiz"
                            class="px-3 py-1 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-lg transition flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-arrows-rotate" :class="isFetchingPayment ? 'fa-spin' : ''"></i>
                        <span>Fetch Payment Status</span>
                    </button>
                </div>

                {{-- Found & Verified --}}
                <template x-if="paymentStatus === 'found' && paymentDetails">
                    <div class="text-xs text-emerald-900 space-y-1">
                        <div class="font-bold flex items-center gap-1.5">
                            <span>✓ Successful Payment Verified:</span>
                            <span class="font-black text-sm" x-text="'₹' + paymentDetails.amount.toLocaleString('en-IN')"></span>
                            <span class="px-2 py-0.5 rounded bg-emerald-200 text-emerald-900 text-[10px] font-bold" x-text="paymentDetails.payment_mode"></span>
                        </div>
                        <div class="font-mono text-[11px] text-emerald-700">
                            Transaction Ref: <strong x-text="paymentDetails.transaction_id"></strong> &bull; Date: <span x-text="paymentDetails.date"></span>
                        </div>
                    </div>
                </template>

                {{-- Not Found / Pending --}}
                <template x-if="paymentStatus === 'not_found'">
                    <div class="space-y-2 text-xs text-amber-900">
                        <p class="font-semibold">No confirmed payment found on record. Enter the Gateway Transaction ID / UTR below to fetch and verify payment before generating the license:</p>
                        <div class="flex gap-2">
                            <input type="text" name="gateway_transaction_id" x-model="manualTxnId"
                                   placeholder="e.g. pay_XXXXX or 12-Digit UPI UTR"
                                   class="flex-1 border border-amber-300 rounded-lg px-3 py-1.5 font-mono text-xs uppercase bg-white">
                            <input type="hidden" name="payment_gateway" value="razorpay">
                        </div>
                    </div>
                </template>
            </div>

            <div class="md:col-span-3 flex items-center justify-between pt-4 border-t">
                <label class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700">
                    <input type="checkbox" name="send_license_email" value="1" checked>
                    <span>Automatically send generated License Key to Business Admin via Outbound SMTP Email</span>
                </label>
                <button type="submit"
                        :disabled="paymentStatus !== 'found' && !manualTxnId"
                        :class="(paymentStatus === 'found' || manualTxnId) ? 'bg-indigo-600 hover:bg-indigo-700 cursor-pointer shadow' : 'bg-slate-300 text-slate-500 cursor-not-allowed'"
                        class="px-6 py-2.5 text-white font-black rounded-xl transition flex items-center gap-2">
                    <i class="fa-solid fa-bolt mr-1.5"></i>
                    <span x-text="(paymentStatus === 'found' || manualTxnId) ? 'Auto-Generate & Activate License Key Now' : 'Fetch Payment to Generate License'"></span>
                </button>
            </div>
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- MODULE 3: CREATE & MANAGE SUBSCRIPTION PLANS                        -->
    <!-- =================================================================== -->
    <!-- =================================================================== -->
    <!-- MODULE 3: SUBSCRIPTION PACKAGES & PLANS (EDIT & DELETE CAPABILITIES) -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'subscription_plans'"
         x-data="{
            isEditing: false,
            editId: null,
            formAction: '{{ route('superadmin.plans.store') }}',
            name: '',
            code: '',
            duration_days: 365,
            price_monthly: 499,
            price_3_months: 1420,
            price_6_months: 2695,
            price_yearly: 4999,
            max_users: 10,
            max_invoices_per_month: 1000,
            max_products: 5000,
            description: '',
            is_active: '1',
            allFeatures: {{ \Illuminate\Support\Js::from(array_keys(\App\Models\SubscriptionPlan::AVAILABLE_FEATURES)) }},
            selectedFeatures: {{ \Illuminate\Support\Js::from(array_keys(\App\Models\SubscriptionPlan::AVAILABLE_FEATURES)) }},
            editPlan(p) {
                this.isEditing = true;
                this.editId = p.id;
                this.formAction = '{{ url('/superadmin/plans') }}/' + p.id;
                this.name = p.name;
                this.code = p.code;
                this.duration_days = p.duration_days;
                this.price_monthly = p.price_monthly;
                this.price_3_months = p.price_3_months || Math.round(p.price_monthly * 3 * 0.95);
                this.price_6_months = p.price_6_months || Math.round(p.price_monthly * 6 * 0.90);
                this.price_yearly = p.price_yearly;
                this.max_users = p.max_users;
                this.max_invoices_per_month = p.max_invoices_per_month;
                this.max_products = p.max_products;
                this.description = p.description || '';
                this.is_active = p.is_active ? '1' : '0';
                this.selectedFeatures = Array.isArray(p.features_json) ? [...p.features_json] : [...this.allFeatures];
                $nextTick(() => {
                    const el = document.getElementById('planFormBox');
                    if (el) el.scrollIntoView({ behavior: 'smooth' });
                });
            },
            resetForm() {
                this.isEditing = false;
                this.editId = null;
                this.formAction = '{{ route('superadmin.plans.store') }}';
                this.name = '';
                this.code = '';
                this.duration_days = 365;
                this.price_monthly = 499;
                this.price_3_months = 1420;
                this.price_6_months = 2695;
                this.price_yearly = 4999;
                this.max_users = 10;
                this.max_invoices_per_month = 1000;
                this.max_products = 5000;
                this.description = '';
                this.is_active = '1';
                this.selectedFeatures = [...this.allFeatures];
            }
         }"
         class="space-y-6" style="display: none;">
        
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900"><i class="fa-solid fa-crown text-amber-500 mr-2"></i>Subscription Packages (Monthly, 3 Mo, 6 Mo & Yearly)</h2>
                <p class="text-xs text-slate-500">Configure tier limits, 4-cycle multi-duration pricing, and manage Edit / Delete options.</p>
            </div>
            <button type="button" @click="resetForm(); document.getElementById('planFormBox').scrollIntoView({ behavior: 'smooth' });"
                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> Create New Plan
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($plans as $plan)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded text-xs font-mono font-bold bg-indigo-50 text-indigo-700">{{ $plan->code }}</span>
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $plan->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                <span class="text-xs font-bold text-slate-500">{{ $plan->duration_days }}d Default</span>
                            </div>
                        </div>
                        <h3 class="text-lg font-black text-slate-900 mt-2">{{ $plan->name }}</h3>
                        <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $plan->description }}</p>

                        {{-- 4 Pricing Cycles Grid --}}
                        <div class="mt-4 grid grid-cols-2 gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-100 text-xs">
                            <div>
                                <span class="text-slate-400 text-[10px] uppercase font-bold block">1 Month</span>
                                <span class="font-bold text-slate-800">₹{{ number_format($plan->price_monthly, 0) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] uppercase font-bold block">3 Months</span>
                                <span class="font-bold text-slate-800">₹{{ number_format($plan->getPriceForCycle('3_months'), 0) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] uppercase font-bold block">6 Months</span>
                                <span class="font-bold text-slate-800">₹{{ number_format($plan->getPriceForCycle('6_months'), 0) }}</span>
                            </div>
                            <div>
                                <span class="text-indigo-600 text-[10px] uppercase font-bold block">1 Year (Annual)</span>
                                <span class="font-black text-indigo-700">₹{{ number_format($plan->price_yearly, 0) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t text-xs text-slate-600 space-y-2">
                        <div class="text-[11px] text-slate-500">
                            Users: <strong>{{ $plan->max_users }}</strong> &bull; Invoices: <strong>{{ number_format($plan->max_invoices_per_month) }}/mo</strong> &bull; Android: <strong>{{ $plan->android_app_access ? 'Yes' : 'No' }}</strong>
                        </div>
                        <div class="text-[11px] text-indigo-700 font-semibold">
                            @php $planFeatCount = is_array($plan->features_json) ? count($plan->features_json) : count(\App\Models\SubscriptionPlan::AVAILABLE_FEATURES); @endphp
                            Authorized Features: <strong>{{ $planFeatCount }} / {{ count(\App\Models\SubscriptionPlan::AVAILABLE_FEATURES) }}</strong>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            {{-- Edit Button --}}
                            <button type="button"
                                    @click="editPlan({
                                        id: {{ $plan->id }},
                                        name: '{{ addslashes($plan->name) }}',
                                        code: '{{ addslashes($plan->code) }}',
                                        duration_days: {{ $plan->duration_days }},
                                        price_monthly: {{ (float)$plan->price_monthly }},
                                        price_3_months: {{ (float)($plan->price_3_months ?? 0) }},
                                        price_6_months: {{ (float)($plan->price_6_months ?? 0) }},
                                        price_yearly: {{ (float)$plan->price_yearly }},
                                        max_users: {{ $plan->max_users }},
                                        max_invoices_per_month: {{ $plan->max_invoices_per_month }},
                                        max_products: {{ $plan->max_products }},
                                        description: '{{ addslashes($plan->description ?? '') }}',
                                        is_active: {{ $plan->is_active ? 'true' : 'false' }},
                                        features_json: {{ \Illuminate\Support\Js::from($plan->features_json) }}
                                    })"
                                    class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-solid fa-pen-to-square text-[11px]"></i> Edit
                            </button>

                            {{-- Delete Button --}}
                            <form action="{{ route('superadmin.plans.destroy', $plan->id) }}" method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete or deactivate the subscription plan [{{ $plan->name }}]?');"
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-trash-can text-[11px]"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <form :action="formAction" method="POST" id="planFormBox" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4 text-sm">
            @csrf
            <template x-if="isEditing">
                <input type="hidden" name="_method" value="PUT">
            </template>

            <div class="flex items-center justify-between border-b pb-3">
                <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid text-indigo-600" :class="isEditing ? 'fa-pen-to-square' : 'fa-plus-circle'"></i>
                    <span x-text="isEditing ? 'Edit Subscription Plan: ' + name : 'Create / Update Subscription Plan'"></span>
                </h3>
                <button type="button" x-show="isEditing" @click="resetForm()" class="px-3 py-1 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
                    <i class="fa-solid fa-xmark mr-1"></i> Cancel Edit
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Plan Name *</label>
                    <input type="text" name="name" x-model="name" required placeholder="e.g. Corporate Multi-GSTIN Unlimited" class="w-full border rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Plan Code *</label>
                    <input type="text" name="code" x-model="code" required placeholder="CORP_UNLIMITED" class="w-full border rounded-xl px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Duration Days *</label>
                    <input type="number" name="duration_days" x-model="duration_days" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>

                {{-- Pricing Tiers: 1 Mo, 3 Mo, 6 Mo, 1 Yr --}}
                <div class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100 md:col-span-4 grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">1 Month Price (₹) *</label>
                        <input type="number" step="0.01" name="price_monthly" x-model="price_monthly" required class="w-full bg-white border rounded-xl px-3 py-2 font-mono font-bold text-slate-800">
                        <span class="text-[10px] text-slate-400">30-day billing cycle</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">3 Months Price (₹)</label>
                        <input type="number" step="0.01" name="price_3_months" x-model="price_3_months" class="w-full bg-white border rounded-xl px-3 py-2 font-mono font-bold text-slate-800">
                        <span class="text-[10px] text-slate-400">Quarterly (90 days)</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">6 Months Price (₹)</label>
                        <input type="number" step="0.01" name="price_6_months" x-model="price_6_months" class="w-full bg-white border rounded-xl px-3 py-2 font-mono font-bold text-slate-800">
                        <span class="text-[10px] text-slate-400">Half-yearly (180 days)</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-700 mb-1">Yearly Price (₹) *</label>
                        <input type="number" step="0.01" name="price_yearly" x-model="price_yearly" required class="w-full bg-white border-2 border-indigo-300 rounded-xl px-3 py-2 font-mono font-black text-indigo-900">
                        <span class="text-[10px] text-indigo-500 font-semibold">Annual (365 days)</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Staff Users *</label>
                    <input type="number" name="max_users" x-model="max_users" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Invoices / Month *</label>
                    <input type="number" name="max_invoices_per_month" x-model="max_invoices_per_month" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Inventory Products *</label>
                    <input type="number" name="max_products" x-model="max_products" required class="w-full border rounded-xl px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Status</label>
                    <select name="is_active" x-model="is_active" class="w-full border rounded-xl px-3 py-2 font-bold">
                        <option value="1">Active</option>
                        <option value="0">Inactive / Hidden</option>
                    </select>
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Plan Description</label>
                    <input type="text" name="description" x-model="description" placeholder="Includes Multi-Branch GSTIN, Web + Android App, 7 Gateways & 7 Invoice Themes" class="w-full border rounded-xl px-3 py-2">
                </div>

                {{-- Subscription Feature Authorization Matrix --}}
                <div class="md:col-span-4 bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2.5">
                    <input type="hidden" name="features_submitted" value="1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-black uppercase text-slate-800">
                            <i class="fa-solid fa-shield-halved text-indigo-600 mr-1.5"></i>
                            Authorized Features Included in this Subscription Plan
                            <span class="ml-1.5 text-[11px] font-bold text-indigo-600" x-text="'(' + selectedFeatures.length + ' / ' + allFeatures.length + ' selected)'"></span>
                        </label>
                        <div class="flex gap-2 text-[11px]">
                            <button type="button" @click="selectedFeatures = [...allFeatures]" class="px-2 py-0.5 bg-indigo-50 text-indigo-700 rounded font-bold hover:bg-indigo-100">Select All</button>
                            <button type="button" @click="selectedFeatures = ['sales_billing']" class="px-2 py-0.5 bg-slate-200 text-slate-700 rounded font-bold hover:bg-slate-300">Basic Only</button>
                            <button type="button" @click="selectedFeatures = []" class="px-2 py-0.5 bg-rose-50 text-rose-700 rounded font-bold hover:bg-rose-100">Clear All</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
                        @foreach(\App\Models\SubscriptionPlan::AVAILABLE_FEATURES as $fKey => $fLabel)
                            <label class="flex items-start gap-2 p-2 bg-white rounded-lg border border-slate-200 cursor-pointer hover:border-indigo-300">
                                <input type="checkbox" name="features_json[]" value="{{ $fKey }}" x-model="selectedFeatures" class="mt-0.5 rounded text-indigo-600">
                                <span class="text-slate-700 font-semibold leading-tight">{{ $fLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t">
                <button type="button" x-show="isEditing" @click="resetForm()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow">
                    <span x-text="isEditing ? 'Update Subscription Plan' : 'Save Subscription Plan'"></span>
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
            <p class="text-xs text-slate-500">Manage Razorpay PG, PayU India PG, PhonePe PG &amp; NEFT/RTGS/IMPS Bank Transfer.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($supportedGateways as $gwKey => $gwLabel)
                @php $cfg = $globalGateways[$gwKey] ?? null; @endphp
                <form action="{{ route('superadmin.payment-gateways.update') }}" method="POST"
                      class="p-4 rounded-xl border {{ $cfg?->is_enabled ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200' }} space-y-3">
                    @csrf
                    <input type="hidden" name="gateway_name" value="{{ $gwKey }}">
                    @if($businesses->first())
                        <input type="hidden" name="business_id" value="{{ $businesses->first()->id }}">
                    @endif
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
                                <input type="text" name="bank_account_name" value="{{ $cfg?->bank_account_name ?: ($businesses->first()?->bank_account_name ?: 'Mondique Solutions (OPC) Private Limited') }}" placeholder="Account Holder Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Bank Name</label>
                                <input type="text" name="bank_name" value="{{ $cfg?->additional_config['bank_name'] ?? ($businesses->first()?->bank_name ?: 'Bank of Baroda') }}" placeholder="Bank Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Account Number *</label>
                                <input type="text" name="bank_account_number" value="{{ $cfg?->bank_account_number ?: ($businesses->first()?->bank_account_number ?: '05860200002265') }}" placeholder="Account Number" class="w-full border rounded px-2.5 py-1.5 font-mono font-bold">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">IFSC Code *</label>
                                <input type="text" name="bank_ifsc_code" value="{{ $cfg?->bank_ifsc_code ?: ($businesses->first()?->bank_ifsc_code ?: 'BARB0PARLIA') }}" placeholder="IFSC Code" class="w-full border rounded px-2.5 py-1.5 font-mono uppercase font-bold">
                            </div>
                            <div class="col-span-2">
                                <label class="block font-bold text-slate-600 mb-1">Branch *</label>
                                <input type="text" name="bank_branch" value="{{ $cfg?->bank_branch ?: ($businesses->first()?->bank_branch ?: 'PARLIAMENT STREET, NEW DELHI') }}" placeholder="Branch Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block text-slate-500 mb-1">
                                    {{ $gwKey === 'bhim_upi' ? 'UPI VPA (Payee Address)' : ($gwKey === 'phonepe' ? 'PhonePe Merchant ID' : 'Key ID / Merchant ID') }}
                                </label>
                                <input type="text" name="key_id_or_merchant_id" value="{{ $cfg?->key_id_or_merchant_id ?: ($gwKey === 'bhim_upi' ? ($businesses->first()?->upi_id ?? '') : '') }}" placeholder="{{ $gwKey === 'bhim_upi' ? 'e.g. taxkrit@okhdfcbank' : 'Merchant ID' }}" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1 flex items-center justify-between">
                                    <span>{{ $gwKey === 'phonepe' ? 'PhonePe Salt Key' : 'Secret Key / Salt Key / Token' }}</span>
                                    @if(!empty($cfg?->key_secret_or_salt))
                                        <span class="text-[10px] text-emerald-600 font-bold"><i class="fa-solid fa-check"></i> Configured</span>
                                    @endif
                                </label>
                                <input type="password" name="key_secret_or_salt" placeholder="{{ !empty($cfg?->key_secret_or_salt) ? '•••••••• (Leave blank to keep)' : 'Enter Secret Key' }}" class="w-full border rounded px-2.5 py-1.5 font-mono">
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
        <!-- Safe 1-Click Demo Account Purge & AI Reminders Trigger Toolbar -->
        <div class="bg-gradient-to-r from-slate-900 to-indigo-950 p-4 rounded-2xl border border-slate-800 shadow flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-broom text-amber-400"></i>
                    Demo & Test Account Purge Desk
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">
                    Cleanly purges all test/demo registrations without touching your master business profile #1 or active accounts.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <form action="{{ route('superadmin.ai-reminders.run') }}" method="POST" class="inline-block">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5">
                        <i class="fa-solid fa-bell"></i> Run AI Reminder Agent Now
                    </button>
                </form>

                <form action="{{ route('superadmin.demo-accounts.purge') }}" method="POST" onsubmit="return confirm('DEMO ACCOUNT PURGE CONFIRMATION:\n\nAre you sure you want to delete all demo/test business accounts (where ID > 1)?\n\nPlatform Master Business #1 will NEVER be affected.\n\nProceed with purge?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5">
                        <i class="fa-solid fa-trash-can"></i> Purge Demo Accounts (1-Click)
                    </button>
                </form>
            </div>
        </div>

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

        <!-- Existing Business User Profiles Editable Cards with Edit & Delete Rights -->
        @forelse($businesses as $biz)
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4 text-sm">
                <form action="{{ route('superadmin.business-profile.update', $biz->id) }}" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div class="flex flex-wrap items-center justify-between border-b pb-3 gap-2">
                        <div>
                            <span class="text-xs font-bold uppercase text-indigo-600">Business Profile ID #{{ $biz->id }}</span>
                            <h3 class="text-lg font-black text-slate-900">{{ $biz->business_name }}</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow transition">
                                <i class="fa-solid fa-floppy-disk mr-1"></i> Save Profile Changes
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Business Legal Name *</label>
                            <input type="text" name="business_name" value="{{ $biz->business_name }}" required class="w-full border rounded-lg px-3 py-1.5">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Admin Email (Login ID) *</label>
                            <input type="email" name="email" value="{{ $biz->email }}" required class="w-full border rounded-lg px-3 py-1.5">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Mobile / WhatsApp *</label>
                            <input type="text" name="phone" value="{{ $biz->phone }}" required class="w-full border rounded-lg px-3 py-1.5">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Reset Admin Password (Optional)</label>
                            <input type="text" name="reset_password" placeholder="Leave blank to keep current" class="w-full border rounded-lg px-3 py-1.5 font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">GSTIN</label>
                            <input type="text" name="gstin" value="{{ $biz->gstin }}" class="w-full border rounded-lg px-3 py-1.5 font-mono uppercase">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">PAN Card No</label>
                            <input type="text" name="pan_number" value="{{ $biz->pan_number }}" class="w-full border rounded-lg px-3 py-1.5 font-mono uppercase">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">CIN Number</label>
                            <input type="text" name="cin_number" value="{{ $biz->cin_number }}" class="w-full border rounded-lg px-3 py-1.5 font-mono uppercase">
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
                            <label class="block font-bold text-slate-600 mb-1">City & Pincode *</label>
                            <div class="flex gap-1">
                                <input type="text" name="city" value="{{ $biz->city }}" required class="w-1/2 border rounded-lg px-2 py-1.5">
                                <input type="text" name="pincode" value="{{ $biz->pincode }}" required class="w-1/2 border rounded-lg px-2 py-1.5 font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Address & State ({{ $biz->state_code }}) *</label>
                            <input type="hidden" name="state_code" value="{{ $biz->state_code }}">
                            <input type="text" name="address_line1" value="{{ $biz->address_line1 }}" required class="w-full border rounded-lg px-3 py-1.5">
                        </div>
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between pt-3 border-t border-slate-100 gap-2">
                    <span class="text-xs text-slate-400">Profile Registered: {{ $biz->created_at?->format('d-M-Y H:i') ?? 'N/A' }}</span>
                    @if((int)$biz->id !== 1)
                        <form action="{{ route('superadmin.businesses.destroy', $biz->id) }}" method="POST" onsubmit="return confirm('PERMANENT DELETION WARNING:\n\nAre you sure you want to permanently delete client business profile [{{ addslashes($biz->business_name) }}]?\n\nThis will remove all associated user accounts, branches, licenses, payments, and data for this client.\n\nThis action cannot be undone!')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-1.5 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 text-xs font-bold rounded-lg border border-rose-200 transition flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-trash-can"></i> Delete Client & Business Profile
                            </button>
                        </form>
                    @else
                        <span class="px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold border border-indigo-200">
                            <i class="fa-solid fa-shield-halved mr-1"></i> Platform Master Account (Protected)
                        </span>
                    @endif
                </div>
            </div>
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

            <!-- Gupshup Enterprise WhatsApp Integration -->
            <div class="pt-6 border-t border-slate-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <i class="fa-brands fa-whatsapp text-emerald-600 text-lg"></i>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Gupshup Enterprise WhatsApp Gateway</h3>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700 cursor-pointer">
                        <input type="checkbox" name="gupshup_enabled" value="1" @checked($mailConfig->gupshup_enabled ?? false) class="rounded">
                        <span>Enable WhatsApp Notifications</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Gupshup App Name</label>
                        <input type="text" name="gupshup_app_name" value="{{ $mailConfig->gupshup_app_name ?: 'TaxKritBilling' }}" placeholder="TaxKritERP" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Gupshup Enterprise API Key</label>
                        <input type="password" name="gupshup_api_key" placeholder="{{ !empty($mailConfig->gupshup_api_key) ? '••••••••••••••••' : 'Enter Gupshup API Key' }}" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Gupshup Source Phone Number</label>
                        <input type="text" name="gupshup_source_number" value="{{ $mailConfig->gupshup_source_number ?: '917834891111' }}" placeholder="919876543210" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                </div>
            </div>

            <!-- Fast2SMS WhatsApp & Transactional Messaging Integration (https://www.fast2sms.com/) -->
            <div class="pt-6 border-t border-slate-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-comments text-amber-500 text-lg"></i>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Fast2SMS WhatsApp & Messaging Gateway</h3>
                        <span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-800">FAST2SMS.COM</span>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-amber-700 cursor-pointer">
                        <input type="checkbox" name="fast2sms_enabled" value="1" @checked($mailConfig->fast2sms_enabled ?? true) class="rounded">
                        <span>Enable Fast2SMS WhatsApp</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1 flex items-center justify-between">
                            <span>Fast2SMS API Key (from https://www.fast2sms.com/dashboard/dev-api)</span>
                            @if(!empty($mailConfig->fast2sms_api_key))
                                <span class="text-emerald-600 font-bold normal-case text-[11px]"><i class="fa-solid fa-circle-check mr-1"></i>Saved in DB</span>
                            @endif
                        </label>
                        <input type="text" name="fast2sms_api_key" value="{{ $mailConfig->fast2sms_api_key ?? '' }}" placeholder="Paste your Fast2SMS Authorization Key" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Fast2SMS Route & Redundancy</label>
                        <div class="p-2 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                            Automatic Failover: Dispatches invoices & reminders via Fast2SMS WhatsApp route. If WhatsApp is inactive, falls back to instant transactional SMS.
                        </div>
                    </div>
                </div>
            </div>

            <!-- GST API Providers & Intelligent Alternating Failover Engine -->
            <div class="pt-6 border-t border-slate-200">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4 bg-slate-900 text-white p-4 rounded-2xl shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-sky-500/20 text-sky-400 flex items-center justify-center font-black text-lg border border-sky-400/30">
                            <i class="fa-solid fa-network-wired"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-white uppercase tracking-wider">GST API Multi-Provider & Alternating Failover</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-sky-400 text-slate-900 uppercase">GstZEN + Alternates</span>
                            </div>
                            <p class="text-xs text-slate-400">Official GstZEN integration with automatic alternating fallback to Sandbox, MasterGST & gstinapi.in</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-300 uppercase mb-1">Primary GST Provider</label>
                            <select name="gst_primary_provider" class="bg-slate-800 text-white border border-slate-700 rounded-xl px-3 py-1.5 text-xs font-bold focus:ring-2 focus:ring-sky-500">
                                <option value="gstzen" @selected(($mailConfig->gst_primary_provider ?? 'gstzen') === 'gstzen')>★ GstZEN API (Recommended Primary GSP)</option>
                                <option value="sandbox" @selected(($mailConfig->gst_primary_provider ?? '') === 'sandbox')>Sandbox.co.in GST API</option>
                                <option value="mastergst" @selected(($mailConfig->gst_primary_provider ?? '') === 'mastergst')>MasterGST API</option>
                                <option value="gstinapi" @selected(($mailConfig->gst_primary_provider ?? '') === 'gstinapi')>GSTINAPI.in</option>
                                <option value="auto" @selected(($mailConfig->gst_primary_provider ?? '') === 'auto')>Auto-Alternating Failover</option>
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-emerald-400 cursor-pointer pt-4">
                            <input type="checkbox" name="gst_failover_enabled" value="1" @checked($mailConfig->gst_failover_enabled ?? true) class="rounded">
                            <span>Auto-Failover Active</span>
                        </label>
                    </div>
                </div>

                <!-- 1. GstZEN API Configuration (Primary Provider) -->
                <div class="p-4 rounded-2xl bg-sky-50/50 border border-sky-200 mb-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-sky-600 text-white flex items-center justify-center text-xs font-black">
                                <i class="fa-solid fa-gem"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 uppercase">GstZEN API (https://www.gstzen.in/)</h4>
                                <span class="text-[11px] text-sky-700">Official GSP Partner • Taxpayer Verification • Return Filing Status • e-Invoice</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="testGstConnection('gstzen')" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-white border border-sky-300 text-sky-700 hover:bg-sky-100 shadow-sm flex items-center gap-1">
                                <i class="fa-solid fa-vial"></i> Test GstZEN
                            </button>
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-sky-800 cursor-pointer">
                                <input type="checkbox" name="gstzen_enabled" value="1" @checked($mailConfig->gstzen_enabled ?? true) class="rounded">
                                <span>Enable GstZEN</span>
                            </label>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1 flex items-center justify-between">
                                <span>GstZEN API Key / Token</span>
                                @if(!empty($mailConfig->gstzen_api_key) || !empty($mailConfig->gstzen_token))
                                    <span class="text-emerald-600 font-bold normal-case text-[11px]"><i class="fa-solid fa-circle-check mr-1"></i>Saved in DB</span>
                                @endif
                            </label>
                            <input type="text" id="gstzen_api_key_input" name="gstzen_api_key" value="{{ $mailConfig->gstzen_api_key ?? ($mailConfig->gstzen_token ?? '') }}" placeholder="Enter GstZEN API Token (from https://my.gstzen.in/api/)" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">GstZEN Status & Capabilities</label>
                            <div id="gstzen_test_status" class="p-2 rounded-xl bg-white border border-sky-200 text-xs text-sky-900 flex items-center justify-between">
                                <span>Status: <strong>{{ !empty($mailConfig->gstzen_api_key) ? 'Configured (Live)' : 'Default / Public Tier Active' }}</strong></span>
                                <span class="text-[10px] text-slate-500">Supports GSTR-1/3B Compliance History</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Alternate GST API: Sandbox.co.in -->
                <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200 mb-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-black">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 uppercase">Sandbox.co.in GST API (Secondary Provider)</h4>
                                <span class="text-[11px] text-emerald-700">Official API: https://sandbox.co.in/ • High-availability alternate provider</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="testGstConnection('sandbox')" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-100 shadow-sm flex items-center gap-1">
                                <i class="fa-solid fa-vial"></i> Test Sandbox
                            </button>
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-emerald-800 cursor-pointer">
                                <input type="checkbox" name="sandbox_enabled" value="1" @checked($mailConfig->sandbox_enabled ?? true) class="rounded">
                                <span>Enable Sandbox</span>
                            </label>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1 flex items-center justify-between">
                                <span>Sandbox API Key</span>
                                @if(!empty($mailConfig->sandbox_api_key))
                                    <span class="text-emerald-600 font-bold normal-case text-[11px]"><i class="fa-solid fa-circle-check mr-1"></i>Saved in DB</span>
                                @endif
                            </label>
                            <input type="text" name="sandbox_api_key" value="{{ $mailConfig->sandbox_api_key ?? '' }}" placeholder="key_live_... / Sandbox API Key" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1 flex items-center justify-between">
                                <span>Sandbox API Secret</span>
                                @if(!empty($mailConfig->sandbox_api_secret))
                                    <span class="text-emerald-600 font-bold normal-case text-[11px]"><i class="fa-solid fa-circle-check mr-1"></i>Saved in DB</span>
                                @endif
                            </label>
                            <input type="password" name="sandbox_api_secret" placeholder="{{ !empty($mailConfig->sandbox_api_secret) ? '••••••••••••••••' : 'Enter Sandbox.co.in API Secret' }}" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                        </div>
                    </div>
                </div>

                <!-- 3. Alternate GST API: MasterGST & GSTINAPI.in -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- MasterGST -->
                    <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-bolt text-amber-600"></i>
                                <h4 class="text-xs font-bold text-slate-900 uppercase">MasterGST API (Alternate)</h4>
                            </div>
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-amber-800 cursor-pointer">
                                <input type="checkbox" name="mastergst_enabled" value="1" @checked($mailConfig->mastergst_enabled ?? true) class="rounded">
                                <span>Enable</span>
                            </label>
                        </div>
                        <div class="space-y-2">
                            <input type="text" name="mastergst_client_id" value="{{ $mailConfig->mastergst_client_id ?? '' }}" placeholder="MasterGST Client ID (Optional)" class="w-full border rounded-xl px-3 py-1.5 text-xs font-mono">
                            <input type="password" name="mastergst_client_secret" placeholder="{{ !empty($mailConfig->mastergst_client_secret) ? '••••••••••••••••' : 'MasterGST Client Secret' }}" class="w-full border rounded-xl px-3 py-1.5 text-xs font-mono">
                        </div>
                    </div>

                    <!-- GSTINAPI.in -->
                    <div class="p-4 rounded-2xl bg-indigo-50/50 border border-indigo-200">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-building-circle-check text-indigo-600"></i>
                                <h4 class="text-xs font-bold text-slate-900 uppercase">GSTINAPI.in (Default)</h4>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="testGstConnection('gstinapi')" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-white border border-indigo-300 text-indigo-700 hover:bg-indigo-100 shadow-sm flex items-center gap-1">
                                    <i class="fa-solid fa-vial"></i> Test API
                                </button>
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-indigo-800 cursor-pointer">
                                    <input type="checkbox" name="gstinapi_enabled" value="1" @checked($mailConfig->gstinapi_enabled ?? true) class="rounded">
                                    <span>Enable</span>
                                </label>
                            </div>
                        </div>
                        <div>
                            <input type="text" name="gstinapi_key" value="{{ $mailConfig->gstinapi_key ?? '' }}" placeholder="Enter gstinapi.in API Key" class="w-full border rounded-xl px-3 py-1.5 text-xs font-mono">
                            <span class="block mt-1 text-[10px] text-slate-500">Public & sheet endpoint fallback supported</span>
                        </div>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 flex items-center gap-2">
                    <i class="fa-solid fa-arrows-rotate text-sky-600"></i>
                    <span><strong>Alternating Failover Workflow:</strong> TaxKrit queries <strong>GstZEN API</strong> first. If it times out or quota is exhausted, it seamlessly tries <strong>Sandbox.co.in</strong>, then <strong>MasterGST</strong>, <strong>gstinapi.in</strong>, and finally guarantees instant offline PAN & State validation without failing the user.</span>
                </div>
            </div>

            <!-- Google OAuth Sign-in & Sign-up Configuration -->
            <div class="pt-6 border-t border-slate-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <i class="fa-brands fa-google text-rose-500 text-lg"></i>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Google / Gmail OAuth Authorization (1-Click Login & Registration)</h3>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="google_auth_enabled" value="1" @checked($mailConfig->google_auth_enabled ?? true) class="rounded">
                        <span>Enable Google Sign-in</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1 flex items-center justify-between">
                            <span>Google OAuth Client ID</span>
                            @if(!empty($mailConfig->google_client_id))
                                <span class="text-emerald-600 font-bold normal-case text-[11px]"><i class="fa-solid fa-circle-check mr-1"></i>Saved in DB</span>
                            @endif
                        </label>
                        <input type="text" name="google_client_id" value="{{ $mailConfig->google_client_id ?? '' }}" placeholder="xxxxxxxxxxxx.apps.googleusercontent.com" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1 flex items-center justify-between">
                            <span>Google OAuth Client Secret</span>
                            @if(!empty($mailConfig->google_client_secret))
                                <span class="text-emerald-600 font-bold normal-case text-[11px]"><i class="fa-solid fa-circle-check mr-1"></i>Saved in DB</span>
                            @endif
                        </label>
                        <input type="text" name="google_client_secret" value="{{ $mailConfig->google_client_secret ?? '' }}" placeholder="Enter Google Client Secret (GOCSPX-...)" class="w-full border rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <div class="mt-2 text-xs text-slate-500">
                    Authorized Redirect URI: <span class="font-mono bg-slate-100 px-2 py-0.5 rounded text-indigo-700 select-all">{{ route('auth.google.callback') }}</span>
                </div>
            </div>

            <!-- AI Receivables & GST Filing Reminder Agent Settings -->
            <div class="pt-6 border-t border-slate-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-robot text-indigo-600 text-lg"></i>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">AI Receivables & GST Filing Reminder Agent</h3>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-indigo-700 cursor-pointer">
                        <input type="checkbox" name="ai_reminder_enabled" value="1" @checked($mailConfig->ai_reminder_enabled ?? true) class="rounded">
                        <span>Enable AI Auto-Reminders</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <label class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="ai_reminder_whatsapp" value="1" @checked($mailConfig->ai_reminder_whatsapp ?? true) class="rounded">
                        <span class="font-bold text-slate-700">Dispatch via Gupshup WhatsApp</span>
                    </label>
                    <label class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="ai_reminder_email" value="1" @checked($mailConfig->ai_reminder_email ?? true) class="rounded">
                        <span class="font-bold text-slate-700">Dispatch via Transactional Email</span>
                    </label>
                    <div class="p-3 rounded-xl border border-slate-200 bg-indigo-50/50 flex items-center justify-between">
                        <span class="font-bold text-indigo-900">15-Day, 7-Day & GST Rules:</span>
                        <span class="px-2 py-0.5 rounded bg-indigo-200 text-indigo-800 text-[10px] font-black">ACTIVE</span>
                    </div>
                </div>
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

    <!-- =================================================================== -->
    <!-- 7. LEGAL & POLICIES EDITOR (PRIVACY, TERMS, REFUND)                  -->
    <!-- =================================================================== -->
    <div x-show="activeTab === 'legal_policies'" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5" style="display: none;">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900"><i class="fa-solid fa-scale-balanced text-indigo-600 mr-2"></i>7. Privacy Policy, Terms &amp; Conditions, and Refund Policy Editor</h2>
                <p class="text-xs text-slate-500">Edit the legal page content shown on your public login, checkout, and policy URLs. Supports plain text or HTML (&lt;section&gt;, &lt;h2&gt;, &lt;p&gt;).</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                <a href="{{ route('policy.privacy') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-indigo-700 border border-slate-200">
                    Privacy Policy <i class="fa-solid fa-arrow-up-right-from-square ml-1 text-[10px]"></i>
                </a>
                <a href="{{ route('policy.terms') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-indigo-700 border border-slate-200">
                    Terms &amp; Conditions <i class="fa-solid fa-arrow-up-right-from-square ml-1 text-[10px]"></i>
                </a>
                <a href="{{ route('policy.refund') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-indigo-700 border border-slate-200">
                    Refund Policy <i class="fa-solid fa-arrow-up-right-from-square ml-1 text-[10px]"></i>
                </a>
            </div>
        </div>

        <form action="{{ route('superadmin.legal-policies.update') }}" method="POST" class="space-y-5 text-xs">
            @csrf
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="font-bold uppercase text-slate-700">1. Privacy Policy Content *</label>
                    <span class="text-[11px] text-slate-400">URL: /privacy-policy</span>
                </div>
                <textarea name="privacy_content" rows="8" required class="w-full border border-slate-300 rounded-xl p-3 font-mono text-xs focus:outline-none focus:border-indigo-600">{{ $legalPolicies['privacy'] ?? '' }}</textarea>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="font-bold uppercase text-slate-700">2. Terms &amp; Conditions Content *</label>
                    <span class="text-[11px] text-slate-400">URL: /terms-and-conditions</span>
                </div>
                <textarea name="terms_content" rows="8" required class="w-full border border-slate-300 rounded-xl p-3 font-mono text-xs focus:outline-none focus:border-indigo-600">{{ $legalPolicies['terms'] ?? '' }}</textarea>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="font-bold uppercase text-slate-700">3. Refund &amp; Cancellation Policy Content *</label>
                    <span class="text-[11px] text-slate-400">URL: /refund-policy</span>
                </div>
                <textarea name="refund_content" rows="8" required class="w-full border border-slate-300 rounded-xl p-3 font-mono text-xs focus:outline-none focus:border-indigo-600">{{ $legalPolicies['refund'] ?? '' }}</textarea>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="font-bold uppercase text-slate-700">4. About Us Content</label>
                    <a href="{{ route('about.us') }}" target="_blank" class="text-[11px] text-indigo-600 hover:underline">URL: /about-us</a>
                </div>
                <textarea name="about_content" rows="5" class="w-full border border-slate-300 rounded-xl p-3 font-mono text-xs focus:outline-none focus:border-indigo-600">{{ $legalPolicies['about'] ?? '' }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="font-bold uppercase text-slate-700 block mb-1.5">About Us Email ID</label>
                    <input type="text" name="about_email" value="{{ $legalPolicies['about_email'] ?? 'admin@miondique.in' }}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-600">
                </div>
                <div>
                    <label class="font-bold uppercase text-slate-700 block mb-1.5">About Us Mobile Number</label>
                    <input type="text" name="about_phone" value="{{ $legalPolicies['about_phone'] ?? '9425178303' }}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-600">
                </div>
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow text-xs">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save All Legal &amp; Policy Pages
                </button>
            </div>
        </form>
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

<script>
function testGstConnection(provider) {
    const statusBox = document.getElementById('gstzen_test_status');
    let keyVal = '';
    let secretVal = '';

    if (provider === 'sandbox') {
        const sbKey = document.querySelector('input[name="sandbox_api_key"]');
        const sbSec = document.querySelector('input[name="sandbox_api_secret"]');
        keyVal = sbKey ? sbKey.value.trim() : '';
        secretVal = sbSec ? sbSec.value.trim() : '';
    } else if (provider === 'gstzen') {
        const apiKeyInput = document.getElementById('gstzen_api_key_input');
        keyVal = apiKeyInput ? apiKeyInput.value.trim() : '';
    } else if (provider === 'gstinapi') {
        const gKey = document.querySelector('input[name="gstinapi_key"]');
        keyVal = gKey ? gKey.value.trim() : '';
    }

    if (statusBox) {
        statusBox.innerHTML = '<span class="text-sky-600 font-bold"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i>Pinging ' + provider.toUpperCase() + ' API...</span>';
    }

    fetch('{{ url("/superadmin/gst-api/test-connection") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            provider: provider,
            api_key: keyVal,
            api_secret: secretVal
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const ms = data.latency_ms ?? data.latency ?? 0;
            statusBox.innerHTML = '<span class="text-emerald-700 font-bold"><i class="fa-solid fa-circle-check mr-1 text-emerald-600"></i>' + (data.message || 'Connected!') + ' (' + ms + 'ms)</span><span class="text-[10px] text-slate-500">Sample: ' + (data.sample_legal || 'OK') + '</span>';
        } else {
            statusBox.innerHTML = '<span class="text-rose-700 font-bold"><i class="fa-solid fa-triangle-exclamation mr-1 text-rose-600"></i>' + (data.message || 'Failed') + '</span>';
        }
    })
    .catch(err => {
        if (statusBox) {
            statusBox.innerHTML = '<span class="text-rose-600 font-bold"><i class="fa-solid fa-circle-xmark mr-1"></i>Request Error: ' + err.message + '</span>';
        }
    });
}
</script>
@endsection
