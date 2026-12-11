@extends('ca.layout')

@section('title', 'Section 44AB Tax Audit & Form 3CD Hub | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-500/10 text-rose-300 border border-rose-500/30">
                    Income Tax Act, 1961 - Sec 44AB & Rule 6G
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-clipboard-check text-rose-400 mr-2.5 text-lg"></i> Section 44AB Tax Audit & Form 3CD Checklist Hub
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Audit turnover threshold testing, Form 3CA/3CB generation readiness, and clause-by-clause statutory disallowance verification.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800 hover:bg-slate-700 transition flex items-center space-x-2 border border-slate-700">
                <i class="fa-solid fa-print"></i>
                <span>Print Audit Checklist</span>
            </button>
            <a href="{{ route('ca.tasks.index') }}" class="px-4 py-2 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 shadow-lg shadow-rose-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-fingerprint"></i>
                <span>Generate UDIN for Audit</span>
            </a>
        </div>
    </div>

    <!-- Client & AY Selector -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form action="{{ route('ca.tax-audit.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div>
                <select name="client_id" onchange="this.form.submit()" class="bg-[#0b0f19] border border-slate-700 focus:border-rose-500 rounded-xl px-3.5 py-2 text-xs text-white">
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" {{ ($selectedClient && $selectedClient->id === $c->id) ? 'selected' : '' }}>
                            {{ $c->client_name }} ({{ $c->pan ?: 'No PAN' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select class="bg-[#0b0f19] border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white">
                    <option>Assessment Year: 2026-27 (FY 2025-26)</option>
                    <option>Assessment Year: 2025-26 (FY 2024-25)</option>
                </select>
            </div>
        </form>

        <div class="flex items-center space-x-2 text-xs text-slate-400">
            <span>Audit Due Date: <strong class="text-amber-400">30th September 2026</strong></span>
            <span class="text-slate-600">•</span>
            <span>Selected Form: <strong class="text-white">{{ ($selectedClient && $selectedClient->business_type === 'Company') ? 'Form 3CA + 3CD' : 'Form 3CB + 3CD' }}</strong></span>
        </div>
    </div>

    <!-- Interactive 44AB Turnover & Applicability Tester -->
    <div class="bg-gradient-to-br from-[#111827] to-[#151c2e] border border-rose-500/20 rounded-2xl p-6 shadow-xl relative overflow-hidden">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-6">
            <div>
                <h3 class="text-base font-bold text-white flex items-center">
                    <i class="fa-solid fa-calculator text-rose-400 mr-2"></i> Section 44AB Applicability Calculator
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Determine if the assessee is mandatorily subject to Tax Audit under Sec 44AB for the current financial year.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-500/10 text-rose-300 border border-rose-500/30">
                Rule 6G Engine
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Assessee Category</label>
                <select id="calcCategory" onchange="runAuditCalc()" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-rose-500 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="business">Business Assessee (Trading / Mfg / Services)</option>
                    <option value="profession">Profession (Legal / Medical / Engg / CA)</option>
                    <option value="44ad">Opting out of 44AD / Lower Profit than Prescribed</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Gross Turnover / Receipts (₹)</label>
                <input type="number" id="calcTurnover" value="84500000" oninput="runAuditCalc()" placeholder="e.g. 50000000" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-rose-500 rounded-xl px-3 py-2 text-xs text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Cash Receipts % of Total</label>
                <div class="flex items-center space-x-2">
                    <input type="number" id="calcCashPct" value="3.5" step="0.1" oninput="runAuditCalc()" placeholder="e.g. 4" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-rose-500 rounded-xl px-3 py-2 text-xs text-white">
                    <span class="text-xs text-slate-400 font-bold">%</span>
                </div>
                <span class="text-[10px] text-slate-500">Threshold: <= 5% enables ₹10 Cr limit</span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Audit Liability Verdict</label>
                <div id="verdictBox" class="p-2.5 rounded-xl border text-xs font-bold flex items-center justify-center space-x-2 bg-emerald-500/10 border-emerald-500/30 text-emerald-300">
                    <i class="fa-solid fa-circle-check"></i>
                    <span id="verdictText">Audit Not Required (Under ₹10 Cr Digital Limit)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 44AB & Form 3CD Key Clauses Checklist -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
        <div class="p-5 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-white flex items-center">
                    <i class="fa-solid fa-list-check text-rose-400 mr-2"></i> Form 3CD Statutory Audit Clauses Checklist
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Verification status of disallowances, tax deductions, and mandatory statutory reporting points.</p>
            </div>
            <div class="flex items-center space-x-2">
                <span class="text-xs text-slate-400">Client: <strong class="text-white">{{ $selectedClient ? $selectedClient->client_name : 'Demo Enterprise' }}</strong></span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">Clause</th>
                        <th class="py-3 px-4">Description / Statutory Rule</th>
                        <th class="py-3 px-4">Audit Status</th>
                        <th class="py-3 px-4">Auditor Findings / Observations</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @foreach($clauses as $c)
                    <tr class="hover:bg-slate-800/30 transition">
                        <td class="py-3 px-4 font-bold text-rose-400">
                            {{ $c['clause'] }}
                        </td>
                        <td class="py-3 px-4 text-white font-semibold">
                            {{ $c['title'] }}
                        </td>
                        <td class="py-3 px-4">
                            @if($c['status'] === 'Verified' || $c['status'] === 'Compliant' || $c['status'] === 'Zero Violation')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                    <i class="fa-solid fa-check mr-1"></i> {{ $c['status'] }}
                                </span>
                            @elseif($c['status'] === 'Not Applicable')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-700 text-slate-300">
                                    N/A
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                    {{ $c['status'] }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-300 text-xs">
                            {{ $c['note'] }}
                        </td>
                        <td class="py-3 px-4 text-right">
                            <button onclick="alert('Viewing working papers and attachments for {{ $c['clause'] }}')" class="px-2.5 py-1 rounded-lg text-slate-400 hover:text-white bg-slate-800 hover:bg-slate-700 transition">
                                <i class="fa-solid fa-file-lines mr-1"></i> Working Paper
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function runAuditCalc() {
    const cat = document.getElementById('calcCategory').value;
    const turnover = parseFloat(document.getElementById('calcTurnover').value) || 0;
    const cashPct = parseFloat(document.getElementById('calcCashPct').value) || 0;
    const box = document.getElementById('verdictBox');
    const text = document.getElementById('verdictText');

    let auditRequired = false;
    let reason = '';

    if (cat === 'profession') {
        if (turnover > 5000000) { // 50 Lakhs (or 75 Lakhs if cash < 5%)
            auditRequired = true;
            reason = 'Audit Required: Gross receipts > ₹50 Lakhs (Sec 44AB(b))';
        } else {
            reason = 'Exempt: Receipts within profession threshold';
        }
    } else if (cat === '44ad') {
        auditRequired = true;
        reason = 'Audit Mandatory: Lower profit claimed under Sec 44AD(4)';
    } else {
        // Business
        if (cashPct <= 5.0) {
            // 10 Crore limit
            if (turnover > 100000000) {
                auditRequired = true;
                reason = 'Audit Required: Turnover exceeds ₹10 Crore digital cap';
            } else {
                reason = 'Audit Not Required (Under ₹10 Cr Digital Limit)';
            }
        } else {
            // 1 Crore limit
            if (turnover > 10000000) {
                auditRequired = true;
                reason = 'Audit Required: Cash > 5% and Turnover > ₹1 Crore';
            } else {
                reason = 'Audit Not Required (Under ₹1 Cr General Limit)';
            }
        }
    }

    if (auditRequired) {
        box.className = 'p-2.5 rounded-xl border text-xs font-bold flex items-center justify-center space-x-2 bg-rose-500/10 border-rose-500/30 text-rose-300';
        box.innerHTML = `<i class="fa-solid fa-circle-exclamation text-rose-400"></i> <span>${reason}</span>`;
    } else {
        box.className = 'p-2.5 rounded-xl border text-xs font-bold flex items-center justify-center space-x-2 bg-emerald-500/10 border-emerald-500/30 text-emerald-300';
        box.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-400"></i> <span>${reason}</span>`;
    }
}
</script>
@endsection
