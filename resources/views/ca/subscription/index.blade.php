@extends('ca.layout')

@section('title', 'CA Subscription & Practice Plans | TaxKrit CA Portal')

@section('content')
@php
    $features = is_array($currentPlan->features_json ?? null)
        ? $currentPlan->features_json
        : (json_decode($currentPlan->features_json ?? '{}', true) ?? []);
    $maxClients = $features['max_clients'] ?? 25;
    $maxScans = $features['ai_scans_per_month'] ?? 100;
    $clientPercent = $maxClients > 0 ? min(100, round(($clientsCount / $maxClients) * 100)) : 0;
    $scanPercent = $maxScans > 0 ? min(100, round(($scansCount / $maxScans) * 100)) : 0;
@endphp

<div class="space-y-8">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight flex items-center">
                <i class="fa-solid fa-crown text-amber-400 mr-2.5 text-lg"></i> CA Practice Subscription & Quotas
            </h1>
            <p class="text-xs text-slate-400 mt-1">Manage firm license tier, AI document scan allowances & multi-staff seats.</p>
        </div>

        <button onclick="document.getElementById('upgradePlanSection').scrollIntoView({behavior: 'smooth'})" class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 shadow-lg shadow-amber-500/20 transition flex items-center space-x-2 self-start sm:self-auto">
            <i class="fa-solid fa-arrow-up-right-dots text-xs text-slate-950 font-bold"></i>
            <span class="text-slate-950 font-black">Upgrade / Renew License</span>
        </button>
    </div>

    <!-- Active License Status Card -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-64 h-64 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-slate-800">
            <div>
                <div class="flex items-center space-x-2 mb-2">
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500/20 text-amber-300 border border-amber-500/40">
                        {{ $currentPlan->name ?? 'CA Practice Active' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-400 border border-emerald-500/40">
                        {{ strtoupper($license->status ?? 'ACTIVE') }}
                    </span>
                </div>
                <h2 class="text-xl font-black text-white">
                    {{ $license->license_key ?? 'TAXKRIT-CA-LICENSE-ACTIVE' }}
                </h2>
                <div class="text-xs text-slate-400 mt-1 flex flex-wrap items-center gap-3">
                    <span>Valid until: <strong class="text-white">{{ $license && $license->expires_at ? $license->expires_at->format('d M Y') : 'Lifetime Practice' }}</strong></span>
                    <span>&bull;</span>
                    <span>Staff Seats: <strong class="text-teal-400">{{ $currentPlan->max_users ?? 5 }} Active Users</strong></span>
                </div>
            </div>

            <div class="bg-[#0b0f19] border border-slate-800 rounded-xl p-4 text-right">
                <div class="text-[10px] uppercase font-bold text-slate-400">Current Plan Billing</div>
                <div class="text-xl font-black text-emerald-400 mt-0.5">
                    ₹{{ number_format($currentPlan->price_monthly ?? 999, 0) }} <span class="text-xs text-slate-400">/ mo</span>
                </div>
                <div class="text-[10px] text-slate-500 mt-0.5">GST Invoices Included</div>
            </div>
        </div>

        <!-- Quota Progress Bars -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-6">
            <!-- Quota 1: Clients -->
            <div class="bg-[#0b0f19]/70 border border-slate-800/80 rounded-xl p-4">
                <div class="flex items-center justify-between mb-2 text-xs">
                    <span class="font-bold text-slate-300 flex items-center">
                        <i class="fa-solid fa-users text-teal-400 mr-2"></i> Client Portfolios Quota
                    </span>
                    <span class="font-mono text-slate-400">
                        <strong class="text-white">{{ $clientsCount }}</strong> / {{ $maxClients >= 9999 ? 'Unlimited' : $maxClients }}
                    </span>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-2 overflow-hidden">
                    <div class="bg-gradient-to-r from-teal-500 to-emerald-400 h-2 rounded-full" style="width: {{ $clientPercent }}%"></div>
                </div>
                <div class="text-[10px] text-slate-500 mt-1.5 flex justify-between">
                    <span>{{ $clientPercent }}% utilized</span>
                    <span>{{ max(0, $maxClients - $clientsCount) }} client slots remaining</span>
                </div>
            </div>

            <!-- Quota 2: AI Scans -->
            <div class="bg-[#0b0f19]/70 border border-slate-800/80 rounded-xl p-4">
                <div class="flex items-center justify-between mb-2 text-xs">
                    <span class="font-bold text-slate-300 flex items-center">
                        <i class="fa-solid fa-wand-magic-sparkles text-amber-400 mr-2"></i> AI Document Scans (This Month)
                    </span>
                    <span class="font-mono text-slate-400">
                        <strong class="text-white">{{ $scansCount }}</strong> / {{ $maxScans >= 9999 ? 'Unlimited' : $maxScans }}
                    </span>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-2 overflow-hidden">
                    <div class="bg-gradient-to-r from-amber-500 to-orange-400 h-2 rounded-full" style="width: {{ $scanPercent }}%"></div>
                </div>
                <div class="text-[10px] text-slate-500 mt-1.5 flex justify-between">
                    <span>{{ $scanPercent }}% consumed</span>
                    <span>Resets on 1st of every month</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Upgrade Plans Comparison Section -->
    <div id="upgradePlanSection" class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="text-center max-w-xl mx-auto mb-8">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-teal-500/10 text-teal-300 border border-teal-500/30">
                Scalable Practice Tiers
            </span>
            <h2 class="text-xl sm:text-2xl font-black text-white mt-1">Upgrade or Renew CA Firm License</h2>
            <p class="text-xs text-slate-400 mt-1">
                Unlock higher client capacity, automated GSTR-2B ITC matching, and unlimited multimodal document parsing.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($plans as $p)
                @php
                    $f = is_array($p->features_json) ? $p->features_json : (json_decode($p->features_json, true) ?? []);
                    $isCurrent = $currentPlan && $currentPlan->id === $p->id;
                    $isPro = str_contains($p->code, 'PRO');
                @endphp
                <div class="border rounded-2xl p-6 relative flex flex-col justify-between transition {{ $isPro ? 'border-teal-500/60 bg-[#0d1522]' : 'border-slate-800 bg-[#0b0f19]' }} hover:border-slate-700">
                    @if($isPro)
                        <div class="absolute -top-3 right-5 px-3 py-0.5 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 font-black text-[10px] rounded-full uppercase tracking-wider shadow">
                            Recommended Firm Tier
                        </div>
                    @endif

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="font-bold text-white text-base">{{ $p->name }}</h3>
                            @if($isCurrent)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Current</span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-400 mb-4">{{ $p->description }}</p>

                        <div class="mb-5 pb-5 border-b border-slate-800">
                            <div class="text-3xl font-black text-white">₹{{ number_format($p->price_monthly, 0) }}</div>
                            <div class="text-xs text-slate-400">per month &bull; or ₹{{ number_format($p->price_yearly, 0) }}/year</div>
                        </div>

                        <ul class="text-xs space-y-2.5 text-slate-300 mb-6">
                            <li class="flex items-center">
                                <i class="fa-solid fa-check text-teal-400 mr-2 text-xs"></i>
                                <span><strong>{{ $f['max_clients'] ?? 25 }}</strong> Client Portfolios</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fa-solid fa-check text-teal-400 mr-2 text-xs"></i>
                                <span><strong>{{ $f['ai_scans_per_month'] ?? 100 }}</strong> AI Document Scans/mo</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fa-solid fa-check text-teal-400 mr-2 text-xs"></i>
                                <span><strong>{{ $p->max_users ?? 5 }}</strong> Staff / Article Assistant Logins</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fa-solid fa-check text-teal-400 mr-2 text-xs"></i>
                                <span>Place of Supply & GSTIN Validator</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fa-solid fa-check text-teal-400 mr-2 text-xs"></i>
                                <span>Section 16(2) ITC Audit Heuristics</span>
                            </li>
                        </ul>
                    </div>

                    <form action="{{ route('ca.subscription.upgrade') }}" method="POST">
                        @csrf
                        <input type="hidden" name="subscription_plan_id" value="{{ $p->id }}">
                        <input type="hidden" name="billing_cycle" value="yearly">

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl font-bold text-xs transition {{ $isCurrent ? 'bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700' : 'bg-teal-600 hover:bg-teal-500 text-white shadow-lg shadow-teal-500/20' }}">
                            {{ $isCurrent ? 'Renew Current Plan (Yearly)' : 'Switch to ' . $p->name }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
