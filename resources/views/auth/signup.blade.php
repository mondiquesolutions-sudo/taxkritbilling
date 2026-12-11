<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Subscription & Register Business — TaxKrit GST ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4 py-8">

    <div class="max-w-4xl w-full bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl"
         x-data="{
            gstin: '',
            businessName: '',
            tradeName: '',
            stateCode: '27',
            city: '',
            pincode: '',
            pan: '',
            ownerName: '',
            ownerPhone: '',
            ownerEmail: '',
            selectedPlanId: '{{ $plans->where('code', 'ENTERPRISE_ERP')->first()?->id ?? $plans->first()?->id }}',
            billingCycle: 'yearly',
            selectedGateway: 'razorpay',
            isPaymentDone: false,
            paymentTxnId: '',
            paymentOrderId: '',
            paymentError: '',
            isLookingUp: false,
            plansData: {
                @foreach($plans as $p)
                    '{{ $p->id }}': {
                        id: '{{ $p->id }}',
                        name: '{{ addslashes($p->name) }}',
                        monthly: {{ (float)$p->price_monthly }},
                        three_months: {{ (float)($p->price_3_months && $p->price_3_months > 0 ? $p->price_3_months : round($p->price_monthly * 3 * 0.95, 2)) }},
                        six_months: {{ (float)($p->price_6_months && $p->price_6_months > 0 ? $p->price_6_months : round($p->price_monthly * 6 * 0.90, 2)) }},
                        yearly: {{ (float)$p->price_yearly }}
                    },
                @endforeach
            },
            get currentAmount() {
                let p = this.plansData[this.selectedPlanId];
                if (!p) return 0;
                if (this.billingCycle === 'monthly') return p.monthly;
                if (this.billingCycle === '3_months') return p.three_months;
                if (this.billingCycle === '6_months') return p.six_months;
                return p.yearly;
            },
            get currentCycleLabel() {
                if (this.billingCycle === 'monthly') return '1 Month (30 Days)';
                if (this.billingCycle === '3_months') return '3 Months (90 Days)';
                if (this.billingCycle === '6_months') return '6 Months (180 Days)';
                return '1 Year (365 Days)';
            },
            get currentPlanName() {
                let p = this.plansData[this.selectedPlanId];
                return p ? p.name : 'Subscription Plan';
            },
            async lookupGstin() {
                let clean = this.gstin.trim().toUpperCase();
                if (clean.length !== 15) {
                    alert('Please enter a valid 15-character GSTIN');
                    return;
                }
                this.isLookingUp = true;
                try {
                    let res = await fetch('{{ url('/public-lookup-gstin') }}/' + encodeURIComponent(clean));
                    let data = await res.json();
                    if (data.status === 'success' && data.result) {
                        let r = data.result;
                        this.businessName = r.legal_name || this.businessName;
                        this.tradeName = r.trade_name || this.businessName;
                        this.stateCode = r.state_code || this.stateCode;
                        this.city = r.city || this.city;
                        this.pincode = r.pincode || this.pincode;
                        this.pan = r.pan_number || r.pan || (clean.length >= 12 ? clean.substring(2, 12) : '');
                    }
                } catch(e) {
                    console.error('GST Lookup error:', e);
                } finally {
                    this.isLookingUp = false;
                }
            },
            initiateRazorpayPayment() {
                if (!this.businessName || !this.ownerEmail || !this.ownerPhone) {
                    alert('Please fill in your Business Name, Email and Phone Number above before proceeding to payment.');
                    return;
                }
                this.paymentError = '';
                let amountInPaise = Math.round(this.currentAmount * 100);
                let self = this;
                let options = {
                    key: '{{ $razorpayKey }}',
                    amount: amountInPaise,
                    currency: 'INR',
                    name: 'TaxKrit GST ERP',
                    description: this.currentPlanName + ' (' + this.currentCycleLabel + ')',
                    image: '{{ asset('images/taxkrit-logo.png') }}',
                    prefill: {
                        name: this.ownerName || this.businessName,
                        email: this.ownerEmail,
                        contact: this.ownerPhone
                    },
                    theme: {
                        color: '#4F46E5'
                    },
                    handler: function (response) {
                        self.isPaymentDone = true;
                        self.paymentTxnId = response.razorpay_payment_id;
                        self.paymentOrderId = response.razorpay_order_id || ('ORD-' + Math.floor(Math.random()*1000000));
                        self.paymentError = '';
                    },
                    modal: {
                        ondismiss: function () {
                            if (!self.isPaymentDone) {
                                self.paymentError = 'Payment checkout was closed before completion. Please retry to continue.';
                            }
                        }
                    }
                };
                let rzp = new Razorpay(options);
                rzp.on('payment.failed', function (resp) {
                    self.paymentError = 'Payment failed: ' + (resp.error.description || 'Unknown error');
                });
                rzp.open();
            },
            onUtrInput() {
                let trimmed = (this.paymentTxnId || '').trim();
                if (trimmed.length >= 4) {
                    this.isPaymentDone = true;
                    this.paymentOrderId = this.paymentOrderId || ('ORD-MANUAL-' + Math.floor(Math.random()*1000000));
                    this.paymentError = '';
                } else if (this.selectedGateway !== 'razorpay') {
                    this.isPaymentDone = false;
                }
            },
            confirmOfflinePayment(id) {
                let trimmed = (id || this.paymentTxnId || '').trim();
                if (trimmed.length < 4) {
                    alert('Please enter your 12-digit UPI reference number or Bank Transfer UTR number (minimum 4 characters).');
                    return;
                }
                this.paymentTxnId = trimmed;
                this.isPaymentDone = true;
                this.paymentOrderId = this.paymentOrderId || ('ORD-MANUAL-' + Math.floor(Math.random()*1000000));
                this.paymentError = '';
            }
         }">

        {{-- Header Banner --}}
        <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-900 px-8 py-6 border-b border-slate-800 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center space-x-3.5">
                <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="w-12 h-12 rounded-xl object-contain bg-white p-1 shadow-lg">
                <div>
                    <h1 class="font-black text-xl text-white tracking-wide">TaxKrit GST ERP</h1>
                    <p class="text-xs text-blue-200">Purchase Subscription & Register Business</p>
                </div>
            </div>
            <div class="text-right">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                    <i class="fa-solid fa-shield-halved"></i> 100% Secure Payment & Instant Activation
                </span>
            </div>
        </div>

        {{-- Main Form Container --}}
        <div class="p-8 bg-white text-slate-800">
            @if(isset($errors) && $errors->any())
                <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('signup.submit') }}" method="POST" class="space-y-6" id="signupForm">
                @csrf

                {{-- Hidden Payment Fields --}}
                <input type="hidden" name="subscription_plan_id" :value="selectedPlanId">
                <input type="hidden" name="billing_cycle" :value="billingCycle">
                <input type="hidden" name="payment_gateway" :value="selectedGateway">
                <input type="hidden" name="gateway_payment_id" :value="paymentTxnId">
                <input type="hidden" name="gateway_order_id" :value="paymentOrderId">

                {{-- Step 1: Subscription Plan Selection --}}
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-4 border-b border-slate-200 gap-2">
                        <div class="text-indigo-900 font-bold text-sm uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-crown text-amber-500"></i>
                            Step 1: Select Subscription Package & Cycle
                        </div>
                        <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl text-xs font-bold overflow-x-auto">
                            <button type="button" @click="billingCycle = 'monthly'"
                                    :class="billingCycle === 'monthly' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1.5 rounded-lg transition whitespace-nowrap">1 Month</button>
                            <button type="button" @click="billingCycle = '3_months'"
                                    :class="billingCycle === '3_months' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1.5 rounded-lg transition whitespace-nowrap">3 Months</button>
                            <button type="button" @click="billingCycle = '6_months'"
                                    :class="billingCycle === '6_months' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1.5 rounded-lg transition whitespace-nowrap">6 Months</button>
                            <button type="button" @click="billingCycle = 'yearly'"
                                    :class="billingCycle === 'yearly' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1.5 rounded-lg transition whitespace-nowrap">1 Year</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($plans as $plan)
                            <div @click="selectedPlanId = '{{ $plan->id }}'"
                                 :class="selectedPlanId == '{{ $plan->id }}' ? 'border-indigo-600 bg-indigo-50/40 ring-2 ring-indigo-600/30 shadow-md' : 'border-slate-200 bg-white hover:border-slate-300 hover:shadow-sm'"
                                 class="relative p-5 rounded-2xl border-2 cursor-pointer transition flex flex-col justify-between">

                                <div>
                                    <div class="flex items-start justify-between gap-2 mb-2">
                                        <h4 class="font-black text-slate-900 text-base leading-tight">{{ $plan->name }}</h4>
                                        <div class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0"
                                             :class="selectedPlanId == '{{ $plan->id }}' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white'">
                                            <i class="fa-solid fa-check text-[10px]" x-show="selectedPlanId == '{{ $plan->id }}'"></i>
                                        </div>
                                    </div>

                                    @if(str_contains(strtoupper($plan->code), 'ENTERPRISE'))
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-amber-500 text-slate-950 mb-2">
                                            Recommended &bull; Multi-Branch &bull; Full ERP
                                        </span>
                                    @elseif(str_contains(strtoupper($plan->code), 'STARTER'))
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-indigo-100 text-indigo-700 mb-2">
                                            Popular &bull; Small Business &bull; Single Branch
                                        </span>
                                    @endif

                                    <div class="mb-3">
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-2xl font-black text-slate-900" x-text="'₹' + Number(
                                                billingCycle === 'monthly' ? plansData['{{ $plan->id }}'].monthly :
                                                billingCycle === '3_months' ? plansData['{{ $plan->id }}'].three_months :
                                                billingCycle === '6_months' ? plansData['{{ $plan->id }}'].six_months :
                                                plansData['{{ $plan->id }}'].yearly
                                            ).toLocaleString('en-IN')">
                                                ₹{{ number_format($plan->price_yearly, 0) }}
                                            </span>
                                            <span class="text-xs text-slate-500 font-semibold" x-text="
                                                billingCycle === 'monthly' ? '/ month' :
                                                billingCycle === '3_months' ? '/ 3 months' :
                                                billingCycle === '6_months' ? '/ 6 months' :
                                                '/ year'
                                            ">/ year</span>
                                        </div>
                                    </div>

                                    <p class="text-xs text-slate-600 line-clamp-2 mb-3">{{ $plan->description }}</p>

                                    <div class="space-y-1.5 text-[11px] text-slate-600 border-t border-slate-100 pt-3">
                                        <div class="flex items-center gap-1.5 font-semibold text-slate-800">
                                            <i class="fa-solid fa-users text-indigo-600 text-[10px]"></i>
                                            <span>Up to {{ $plan->max_users }} Staff Users</span>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <i class="fa-solid fa-file-invoice text-emerald-600 text-[10px]"></i>
                                            <span>{{ $plan->max_invoices_per_month > 10000 ? 'Unlimited' : number_format($plan->max_invoices_per_month) }} Invoices/mo</span>
                                        </div>
                                        @if($plan->android_app_access)
                                            <div class="flex items-center gap-1.5 text-emerald-700 font-semibold">
                                                <i class="fa-brands fa-android text-emerald-600 text-[10px]"></i>
                                                <span>Android Mobile App Included</span>
                                            </div>
                                        @endif
                                        @if($plan->gst_reports_enabled)
                                            <div class="flex items-center gap-1.5">
                                                <i class="fa-solid fa-chart-pie text-indigo-600 text-[10px]"></i>
                                                <span>GSTR-1, 3B & HSN Summary</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                    <span class="font-bold text-indigo-700" x-show="selectedPlanId == '{{ $plan->id }}'">
                                        <i class="fa-solid fa-circle-check mr-1"></i> Selected
                                    </span>
                                    <span class="text-slate-400" x-show="selectedPlanId != '{{ $plan->id }}'">
                                        Click to Select
                                    </span>
                                    <span class="text-slate-500 font-bold" x-text="billingCycle === 'monthly' ? '30 Days' : (billingCycle === '3_months' ? '90 Days' : (billingCycle === '6_months' ? '180 Days' : '{{ $plan->duration_days }} Days'))"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Step 2: Business & Statutory Details --}}
                <div>
                    <div class="flex items-center gap-2 pb-2 mb-4 border-b border-slate-200 text-indigo-900 font-bold text-sm uppercase tracking-wider">
                        <i class="fa-solid fa-building text-indigo-600"></i>
                        Step 2: Business & Statutory Details
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div class="md:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">
                                GSTIN (15 Digits) — <span class="text-slate-400 font-normal">Optional for unregistered firms</span>
                            </label>
                            <div class="flex gap-2">
                                <input type="text" name="gstin" x-model="gstin" maxlength="15"
                                       placeholder="e.g. 27AAACR5055K1Z5"
                                       class="flex-1 uppercase font-mono font-bold tracking-wider border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                                <button type="button" @click="lookupGstin()"
                                        :disabled="isLookingUp"
                                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-xs transition flex items-center gap-1.5 disabled:opacity-50">
                                    <i class="fa-solid fa-magnifying-glass" x-show="!isLookingUp"></i>
                                    <i class="fa-solid fa-spinner fa-spin" x-show="isLookingUp"></i>
                                    Auto-Fetch
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Business Constitution *</label>
                            <select name="business_type" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-xs focus:outline-none focus:border-indigo-600 bg-white">
                                <option value="pvt_ltd">Private Limited Company</option>
                                <option value="proprietorship">Sole Proprietorship</option>
                                <option value="partnership">Partnership Firm</option>
                                <option value="llp">Limited Liability Partnership (LLP)</option>
                                <option value="public_ltd">Public Limited Company</option>
                                <option value="trust">Trust / Society / NGO</option>
                                <option value="other">Other Entity</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Business / Company Legal Name *</label>
                            <input type="text" name="business_name" x-model="businessName" required
                                   placeholder="e.g. Acme Enterprises Limited"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Trade Name / Brand</label>
                            <input type="text" name="trade_name" x-model="tradeName"
                                   placeholder="e.g. Acme Store"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">PAN Number</label>
                            <input type="text" name="pan_number" x-model="pan" maxlength="10"
                                   placeholder="e.g. AAACR5055K"
                                   class="w-full uppercase font-mono border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">GST State *</label>
                            <select name="state_code" x-model="stateCode" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-xs focus:outline-none focus:border-indigo-600 bg-white font-mono">
                                @foreach($states as $code => $name)
                                    <option value="{{ $code }}">{{ $code }} — {{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">City / Town *</label>
                            <input type="text" name="city" x-model="city" required placeholder="e.g. Mumbai"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>
                    </div>
                </div>

                {{-- Step 3: Administrator / Owner Account --}}
                <div>
                    <div class="flex items-center gap-2 pb-2 mb-4 border-b border-slate-200 text-indigo-900 font-bold text-sm uppercase tracking-wider">
                        <i class="fa-solid fa-user-shield text-indigo-600"></i>
                        Step 3: Administrator Login Credentials
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Owner / Administrator Name *</label>
                            <input type="text" name="name" x-model="ownerName" required placeholder="e.g. Rajesh Kumar"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Mobile / WhatsApp Number *</label>
                            <input type="tel" name="phone" x-model="ownerPhone" required placeholder="e.g. 9876543210"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Official Business Email Address (Login ID) *</label>
                            <input type="email" name="email" x-model="ownerEmail" required placeholder="admin@yourdomain.com"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Password * (Min 6 Characters)</label>
                            <input type="password" name="password" required placeholder="••••••••"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Confirm Password *</label>
                            <input type="password" name="password_confirmation" required placeholder="••••••••"
                                   class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-600">
                        </div>
                    </div>
                </div>

                {{-- Step 4: Payment Gateway Checkout (Mandatory before Signup) --}}
                <div class="p-5 rounded-2xl border-2 border-indigo-200 bg-indigo-50/30 space-y-4">
                    <div class="flex items-center justify-between border-b border-indigo-200 pb-3">
                        <div class="text-indigo-950 font-bold text-sm uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-credit-card text-indigo-600"></i>
                            Step 4: Payment Gateway Checkout (Mandatory)
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-slate-500 font-semibold">Total Payable:</span>
                            <span class="text-lg font-black text-indigo-700 ml-1" x-text="'₹' + currentAmount.toLocaleString('en-IN')"></span>
                        </div>
                    </div>

                    {{-- Gateway Selection Tabs --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                        <button type="button" @click="selectedGateway = 'razorpay'"
                                :class="selectedGateway === 'razorpay' ? 'bg-indigo-600 text-white font-bold shadow' : 'bg-white text-slate-700 border border-slate-200'"
                                class="p-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
                            <i class="fa-solid fa-bolt"></i> Razorpay (Cards, UPI, NetBanking)
                        </button>
                        <button type="button" @click="selectedGateway = 'bhim_upi'"
                                :class="selectedGateway === 'bhim_upi' ? 'bg-indigo-600 text-white font-bold shadow' : 'bg-white text-slate-700 border border-slate-200'"
                                class="p-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
                            <i class="fa-solid fa-qrcode"></i> BHIM UPI QR (Instant)
                        </button>
                        <button type="button" @click="selectedGateway = 'bank_transfer'"
                                :class="selectedGateway === 'bank_transfer' ? 'bg-indigo-600 text-white font-bold shadow' : 'bg-white text-slate-700 border border-slate-200'"
                                class="p-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
                            <i class="fa-solid fa-building-columns"></i> Bank Transfer (NEFT/IMPS)
                        </button>
                    </div>

                    {{-- 1. Razorpay Checkout Pane --}}
                    <div x-show="selectedGateway === 'razorpay'" class="bg-white p-4 rounded-xl border border-slate-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h5 class="font-bold text-slate-800 text-sm">Instant Online Payment via Razorpay</h5>
                                <p class="text-xs text-slate-500">Supports UPI (GPay, PhonePe, Paytm), Credit/Debit Cards & Net Banking</p>
                            </div>
                            <button type="button" @click="initiateRazorpayPayment()"
                                    :disabled="isPaymentDone"
                                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-400 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                                <i class="fa-solid fa-lock"></i>
                                <span x-text="isPaymentDone ? 'Payment Verified' : 'Pay ₹' + currentAmount.toLocaleString('en-IN') + ' Now'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- 2. BHIM UPI QR Pane (Admin Dashboard UPI Account) --}}
                    <div x-show="selectedGateway === 'bhim_upi'" class="bg-white p-4 rounded-xl border border-slate-200 space-y-3" style="display: none;">
                        <div class="flex flex-col md:flex-row items-center gap-4">
                            <img :src="'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent('upi://pay?pa={{ $bhimVpa }}&pn=' + encodeURIComponent('{{ $adminBank['account_name'] }}') + '&am=' + currentAmount + '&cu=INR')"
                                 alt="UPI QR" class="w-32 h-32 rounded-lg border p-1 bg-white shadow-sm">
                            <div class="flex-1 space-y-2 text-xs">
                                <p class="font-bold text-slate-800">Scan QR code using Any UPI App (Google Pay, PhonePe, Paytm, BHIM):</p>
                                <p class="font-mono text-slate-600 bg-slate-50 p-2 rounded border">UPI VPA: <strong class="text-indigo-700">{{ $bhimVpa }}</strong></p>
                                <p class="text-[11px] text-slate-500">Payee: <strong>{{ $adminBank['account_name'] }}</strong></p>
                                <div class="flex gap-2 pt-1">
                                    <input type="text" x-model="paymentTxnId" @input="onUtrInput()" placeholder="Enter 12-Digit UPI Ref / UTR Number"
                                           class="flex-1 border rounded-lg px-3 py-1.5 font-mono text-xs uppercase">
                                    <button type="button" @click="confirmOfflinePayment(paymentTxnId)"
                                            class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-xs">
                                        Confirm UTR
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Bank Transfer Pane (Strictly Admin Dashboard Account - Demo Account Removed) --}}
                    <div x-show="selectedGateway === 'bank_transfer'" class="bg-white p-4 rounded-xl border border-slate-200 space-y-3" style="display: none;">
                        <div class="text-xs space-y-2 text-slate-700">
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                <div>
                                    <span class="text-slate-500 block text-[11px]">Beneficiary Name:</span>
                                    <strong class="text-slate-900 font-bold">{{ $adminBank['account_name'] }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block text-[11px]">Bank Name:</span>
                                    <strong class="text-slate-900 font-bold">{{ $adminBank['bank_name'] }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block text-[11px]">Account Number:</span>
                                    <strong class="text-indigo-700 font-mono font-black text-sm tracking-wide">{{ $adminBank['account_number'] }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block text-[11px]">IFSC Code & Branch:</span>
                                    <strong class="text-slate-900 font-mono font-bold">{{ $adminBank['ifsc_code'] }}</strong>
                                    <span class="text-slate-600 block text-[10px]">{{ $adminBank['branch'] }}</span>
                                </div>
                            </div>
                            <div class="flex gap-2 pt-1">
                                <input type="text" x-model="paymentTxnId" @input="onUtrInput()" placeholder="Enter NEFT / RTGS / IMPS Reference / UTR Number"
                                       class="flex-1 border rounded-lg px-3 py-1.5 font-mono text-xs uppercase">
                                <button type="button" @click="confirmOfflinePayment(paymentTxnId)"
                                        class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-xs">
                                    Confirm Transfer
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Payment Status Banner --}}
                    <template x-if="isPaymentDone">
                        <div class="p-3.5 bg-emerald-100 border border-emerald-300 rounded-xl text-emerald-800 text-xs font-bold flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                                <div>
                                    <div x-text="selectedGateway === 'razorpay' ? 'Payment Verified Successfully!' : 'Offline Payment Reference / UTR Ready for Verification'"></div>
                                    <div class="text-[11px] font-normal font-mono" x-text="'Ref ID: ' + paymentTxnId"></div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 bg-emerald-600 text-white rounded-lg text-[10px] uppercase tracking-wider">Ready to Register</span>
                        </div>
                    </template>

                    <template x-if="!isPaymentDone">
                        <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-xs flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                            <span>Subscription payment is required before registration. Pay online via Razorpay or enter your UPI / NEFT UTR number above.</span>
                        </div>
                    </template>

                    <template x-if="paymentError">
                        <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs font-semibold" x-text="paymentError"></div>
                    </template>
                </div>

                {{-- Submit Button & Navigation --}}
                <div class="pt-4 border-t border-slate-100 space-y-3">
                    <button type="submit"
                            :disabled="!isPaymentDone"
                            :class="isPaymentDone ? 'bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 cursor-pointer shadow-lg' : 'bg-slate-300 text-slate-500 cursor-not-allowed'"
                            class="w-full py-4 text-white font-black text-sm rounded-xl transition flex items-center justify-center gap-2">
                        <i class="fa-solid" :class="isPaymentDone ? 'fa-circle-check' : 'fa-lock'"></i>
                        <span x-text="isPaymentDone ? (selectedGateway === 'razorpay' ? '✓ Complete Business Registration & Activate License' : '✓ Complete Registration & Submit UTR for Verification') : 'Enter Payment UTR / Complete Checkout Above to Register'"></span>
                    </button>

                    <div class="relative flex py-2 items-center">
                        <div class="flex-grow border-t border-slate-200"></div>
                        <span class="flex-shrink mx-3 text-xs uppercase tracking-wider text-slate-400 font-bold">Or Instant Sign Up</span>
                        <div class="flex-grow border-t border-slate-200"></div>
                    </div>

                    <a href="{{ route('auth.google') }}" class="w-full py-3 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-bold rounded-xl shadow-sm hover:shadow transition text-sm flex items-center justify-center gap-2.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Sign up with Google / Gmail</span>
                    </a>

                    <div class="text-center text-xs text-slate-500 pt-2">
                        <span>Already registered? <a href="{{ route('login') }}" class="font-bold text-indigo-600 hover:underline">Sign In here &rarr;</a></span>
                    </div>
                </div>
            </form>
        </div>

        {{-- Footer --}}
        <div class="bg-slate-950 px-8 py-4 border-t border-slate-800 text-center text-xs text-slate-400">
            Developed by <strong>Mondique Solutions (OPC) Private Limited</strong> &bull; TaxKrit GST ERP
        </div>
    </div>

</body>
</html>
