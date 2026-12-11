<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CA Registration & Subscription | TaxKrit CA Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .plan-card.active { border-color: #14b8a6; background: rgba(20, 184, 166, 0.08); }
    </style>
</head>
<body class="bg-[#080c14] text-slate-100 min-h-screen py-10 px-4 antialiased">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-tr from-teal-600 to-emerald-400 items-center justify-center text-white font-black text-2xl shadow-xl shadow-teal-500/20 mb-3">
                CA
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Onboard Your CA & Tax Practice</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1 max-w-lg mx-auto">
                Comprehensive Client Filing Hub, AI Document Analyser with ITC Reconciliation, and Multi-Staff Practice Suite.
            </p>
        </div>

        @if($errors->any())
            <div class="p-4 mb-6 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">
                <div class="font-bold flex items-center mb-1"><i class="fa-solid fa-triangle-exclamation mr-1.5"></i> Registration Form Errors</div>
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('ca.signup.submit') }}" method="POST" id="caSignupForm" class="space-y-8">
            @csrf

            <!-- STEP 1: Select Subscription Plan -->
            <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-slate-800 mb-6 gap-3">
                    <div>
                        <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-teal-500/10 text-teal-300 border border-teal-500/30">Step 1</span>
                        <h2 class="text-lg font-bold text-white mt-1">Select Practice Subscription Plan</h2>
                    </div>
                    <!-- Billing Cycle Switcher -->
                    <div class="inline-flex p-1 bg-[#090d16] border border-slate-800 rounded-xl text-xs">
                        <button type="button" onclick="setCycle('monthly')" id="btn-monthly" class="px-3 py-1.5 rounded-lg font-semibold transition bg-teal-600 text-white">Monthly</button>
                        <button type="button" onclick="setCycle('yearly')" id="btn-yearly" class="px-3 py-1.5 rounded-lg font-semibold transition text-slate-400 hover:text-white flex items-center">
                            Yearly <span class="ml-1.5 text-[9px] bg-emerald-500/20 text-emerald-300 px-1.5 py-0.5 rounded font-black">SAVE 20%</span>
                        </button>
                    </div>
                </div>

                <input type="hidden" name="billing_cycle" id="input_billing_cycle" value="{{ old('billing_cycle', 'monthly') }}">
                @php $plansList = $plans ?? collect([]); @endphp
                <input type="hidden" name="subscription_plan_id" id="input_plan_id" value="{{ old('subscription_plan_id', optional($plansList->first())->id ?? 1) }}">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach($plansList as $index => $plan)
                        @php
                            $features = is_array($plan->features_json) ? $plan->features_json : (json_decode($plan->features_json, true) ?? []);
                            $isFirst = $index === 0;
                            $isPopular = str_contains($plan->code, 'PRO');
                        @endphp
                        <div onclick="selectPlan({{ $plan->id }}, '{{ $plan->code }}')" id="plan-card-{{ $plan->id }}"
                             class="plan-card relative cursor-pointer border rounded-2xl p-5 transition-all {{ $isFirst ? 'active border-teal-500' : 'border-slate-800 bg-[#0d121f]' }} hover:border-slate-700">
                            @if($isPopular)
                                <div class="absolute -top-3 right-4 px-2.5 py-0.5 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 font-black text-[10px] rounded-full uppercase tracking-wider shadow">
                                    Most Popular
                                </div>
                            @endif

                            <div class="flex items-center justify-between mb-3">
                                <h3 class="font-bold text-white text-sm">{{ $plan->name }}</h3>
                                <div class="w-5 h-5 rounded-full border border-slate-600 flex items-center justify-center plan-radio-indicator">
                                    <div class="w-2.5 h-2.5 rounded-full bg-teal-400 {{ $isFirst ? '' : 'hidden' }}"></div>
                                </div>
                            </div>

                            <p class="text-[11px] text-slate-400 mb-4 min-h-[32px]">{{ $plan->description }}</p>

                            <div class="mb-4">
                                <div class="price-monthly {{ old('billing_cycle') === 'yearly' ? 'hidden' : '' }}">
                                    <span class="text-2xl font-black text-white">₹{{ number_format($plan->price_monthly, 0) }}</span>
                                    <span class="text-xs text-slate-400">/ month</span>
                                </div>
                                <div class="price-yearly {{ old('billing_cycle') === 'yearly' ? '' : 'hidden' }}">
                                    <span class="text-2xl font-black text-emerald-400">₹{{ number_format($plan->price_yearly, 0) }}</span>
                                    <span class="text-xs text-slate-400">/ year</span>
                                </div>
                            </div>

                            <ul class="text-xs space-y-2 text-slate-300 pt-3 border-t border-slate-800/80">
                                <li class="flex items-center">
                                    <i class="fa-solid fa-check text-teal-400 text-[10px] mr-2"></i>
                                    <span><strong>{{ $features['max_clients'] ?? 25 }}</strong> Active Clients</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fa-solid fa-check text-teal-400 text-[10px] mr-2"></i>
                                    <span><strong>{{ $features['ai_scans_per_month'] ?? 100 }}</strong> AI Document Scans/mo</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fa-solid fa-check text-teal-400 text-[10px] mr-2"></i>
                                    <span>Automated ITC Reconciliation</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fa-solid fa-check text-teal-400 text-[10px] mr-2"></i>
                                    <span>Client Secure Vault</span>
                                </li>
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- STEP 2: CA Firm & Partner Details -->
            <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
                <div class="pb-4 border-b border-slate-800 mb-6">
                    <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-teal-500/10 text-teal-300 border border-teal-500/30">Step 2</span>
                    <h2 class="text-lg font-bold text-white mt-1">CA Firm & Practitioner Credentials</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">CA / Partner Full Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            placeholder="CA Rameshwar Sharma"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">CA Firm / Practice Name *</label>
                        <input type="text" name="ca_firm_name" value="{{ old('ca_firm_name') }}" required
                            placeholder="R. Sharma & Associates, Chartered Accountants"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">ICAI Membership No. / FRN (Optional)</label>
                        <input type="text" name="icai_reg_no" value="{{ old('icai_reg_no') }}"
                            placeholder="e.g. 512345 / 123456N"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-white uppercase">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Mobile Number *</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" required
                            placeholder="9820012345"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Official Email Address *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                            placeholder="ca.partner@firm.com"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">City & State</label>
                        <input type="text" readonly value="Mumbai, Maharashtra"
                            class="w-full bg-[#0b0f19]/60 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-slate-400">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Password *</label>
                        <input type="password" name="password" required minlength="6"
                            placeholder="••••••••"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Confirm Password *</label>
                        <input type="password" name="password_confirmation" required minlength="6"
                            placeholder="••••••••"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-white">
                    </div>
                </div>
            </div>

            <!-- STEP 3: Payment / Activation Method -->
            <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
                <div class="pb-4 border-b border-slate-800 mb-5">
                    <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-teal-500/10 text-teal-300 border border-teal-500/30">Step 3</span>
                    <h2 class="text-lg font-bold text-white mt-1">Payment & Activation Option</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="flex items-center p-3.5 border border-teal-500/40 bg-teal-500/5 rounded-xl cursor-pointer">
                        <input type="radio" name="payment_method" value="trial_instant" checked class="text-teal-500 focus:ring-teal-500">
                        <div class="ml-3">
                            <div class="text-xs font-bold text-white">Instant CA Trial Mode</div>
                            <div class="text-[10px] text-teal-400">Full Access for 30 Days</div>
                        </div>
                    </label>

                    <label class="flex items-center p-3.5 border border-slate-800 bg-[#0d121f] rounded-xl cursor-pointer hover:border-slate-700">
                        <input type="radio" name="payment_method" value="razorpay" class="text-teal-500 focus:ring-teal-500">
                        <div class="ml-3">
                            <div class="text-xs font-bold text-white">UPI / Razorpay / NetBanking</div>
                            <div class="text-[10px] text-slate-400">Instant Online Receipt</div>
                        </div>
                    </label>

                    <label class="flex items-center p-3.5 border border-slate-800 bg-[#0d121f] rounded-xl cursor-pointer hover:border-slate-700">
                        <input type="radio" name="payment_method" value="bank_transfer" class="text-teal-500 focus:ring-teal-500">
                        <div class="ml-3">
                            <div class="text-xs font-bold text-white">Direct Firm NEFT / RTGS</div>
                            <div class="text-[10px] text-slate-400">Official Firm Invoice</div>
                        </div>
                    </label>
                </div>

                <div class="mt-6 pt-5 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="text-xs text-slate-400 flex items-center">
                        <i class="fa-solid fa-lock text-teal-400 mr-2 text-sm"></i>
                        <span>End-to-End Encrypted &bull; 100% Tax Data Isolation Guarantee</span>
                    </div>

                    <button type="submit" class="w-full sm:w-auto px-8 py-3 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 shadow-xl shadow-teal-500/20 transition-all flex items-center justify-center space-x-2">
                        <span>Activate CA Portal Workspace</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </div>
            </div>
        </form>

        <div class="mt-8 text-center text-xs text-slate-500">
            Already have a CA account?
            <a href="{{ route('ca.login') }}" class="text-teal-400 font-bold hover:underline ml-1">Sign In Here</a>
        </div>
    </div>

    <script>
        function setCycle(cycle) {
            document.getElementById('input_billing_cycle').value = cycle;
            const btnM = document.getElementById('btn-monthly');
            const btnY = document.getElementById('btn-yearly');

            if (cycle === 'yearly') {
                btnY.className = 'px-3 py-1.5 rounded-lg font-semibold transition bg-teal-600 text-white flex items-center';
                btnM.className = 'px-3 py-1.5 rounded-lg font-semibold transition text-slate-400 hover:text-white';
                document.querySelectorAll('.price-monthly').forEach(el => el.classList.add('hidden'));
                document.querySelectorAll('.price-yearly').forEach(el => el.classList.remove('hidden'));
            } else {
                btnM.className = 'px-3 py-1.5 rounded-lg font-semibold transition bg-teal-600 text-white';
                btnY.className = 'px-3 py-1.5 rounded-lg font-semibold transition text-slate-400 hover:text-white flex items-center';
                document.querySelectorAll('.price-yearly').forEach(el => el.classList.add('hidden'));
                document.querySelectorAll('.price-monthly').forEach(el => el.classList.remove('hidden'));
            }
        }

        function selectPlan(id, code) {
            document.getElementById('input_plan_id').value = id;
            document.querySelectorAll('.plan-card').forEach(c => {
                c.classList.remove('active', 'border-teal-500');
                c.classList.add('border-slate-800', 'bg-[#0d121f]');
                const dot = c.querySelector('.plan-radio-indicator div');
                if (dot) dot.classList.add('hidden');
            });
            const activeCard = document.getElementById('plan-card-' + id);
            if (activeCard) {
                activeCard.classList.add('active', 'border-teal-500');
                activeCard.classList.remove('border-slate-800', 'bg-[#0d121f]');
                const dot = activeCard.querySelector('.plan-radio-indicator div');
                if (dot) dot.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>
