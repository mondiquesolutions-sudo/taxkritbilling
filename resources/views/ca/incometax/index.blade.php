@extends('ca.layout')

@section('title', 'Income Tax Regime Comparator & Advance Tax Planner | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-indigo-500/10 text-indigo-300 border border-indigo-500/30">
                    Finance Act 2024-25 & Sec 115BAC Default Regime
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-scale-balanced text-indigo-400 mr-2.5 text-lg"></i> Income Tax & Advance Tax Planning Studio
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Side-by-side Old vs New Regime tax calculation, Section 87A rebate optimization, and 4-quarter Advance Tax liability scheduler.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800 hover:bg-slate-700 transition flex items-center space-x-2 border border-slate-700">
                <i class="fa-solid fa-print"></i>
                <span>Print Tax Computation</span>
            </button>
            <a href="{{ route('ca.tasks.index') }}" class="px-4 py-2 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 shadow-lg shadow-indigo-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-calendar-check"></i>
                <span>ITR Filing Tasks</span>
            </a>
        </div>
    </div>

    <!-- Client Quick Select -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-xs text-slate-400">Assessee:</span>
            <select id="clientSelector" onchange="loadClientPreset(this.value)" class="bg-[#0b0f19] border border-slate-700 focus:border-indigo-500 rounded-xl px-3.5 py-2 text-xs text-white">
                @foreach($clients as $c)
                    <option value="{{ $c->id }}" data-turnover="{{ $c->turnover_annual }}" data-pan="{{ $c->pan }}">
                        {{ $c->client_name }} ({{ $c->pan ?: 'No PAN' }})
                    </option>
                @endforeach
            </select>
            <span class="text-xs text-slate-400">AY: <strong class="text-white">2026-27 (FY 2025-26)</strong></span>
        </div>
        <div class="text-xs text-emerald-400 font-semibold flex items-center">
            <i class="fa-solid fa-circle-check mr-1.5"></i> Section 115BAC (New Regime) is default
        </div>
    </div>

    <!-- Old vs New Regime Comparator Engine -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Input Parameters Panel -->
        <div class="lg:col-span-5 bg-[#111827] border border-slate-800 rounded-2xl p-5 shadow-xl space-y-4">
            <h3 class="text-sm font-bold text-white flex items-center pb-3 border-b border-slate-800">
                <i class="fa-solid fa-sliders text-indigo-400 mr-2"></i> Tax Computation Inputs
            </h3>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Gross Annual Income / Net Business Profit (₹)</label>
                <input type="number" id="inpIncome" value="1500000" oninput="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-indigo-500 rounded-xl px-3 py-2 text-xs text-white font-mono">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Salaried Assessee?</label>
                    <select id="inpSalaried" onchange="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="yes">Yes (₹75k Std Ded New / ₹50k Old)</option>
                        <option value="no">No (Business / Profession)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Assessee Age</label>
                    <select id="inpAge" onchange="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="regular">< 60 Years (General)</option>
                        <option value="senior">60 to 79 (Senior Citizen)</option>
                        <option value="super">80+ (Super Senior)</option>
                    </select>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-800">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-2">Old Regime Deductions (Chapter VI-A)</span>

                <div class="space-y-3">
                    <div>
                        <div class="flex justify-between text-xs text-slate-300 mb-1">
                            <span>Section 80C (PPF, ELSS, LIC, PF)</span>
                            <span class="text-slate-500">Max ₹1,50,000</span>
                        </div>
                        <input type="number" id="inp80C" value="150000" oninput="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-indigo-500 rounded-xl px-3 py-1.5 text-xs text-white font-mono">
                    </div>

                    <div>
                        <div class="flex justify-between text-xs text-slate-300 mb-1">
                            <span>Section 80D (Health Mediclaim)</span>
                            <span class="text-slate-500">Self + Parents</span>
                        </div>
                        <input type="number" id="inp80D" value="25000" oninput="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-indigo-500 rounded-xl px-3 py-1.5 text-xs text-white font-mono">
                    </div>

                    <div>
                        <div class="flex justify-between text-xs text-slate-300 mb-1">
                            <span>Sec 24(b) Home Loan Interest</span>
                            <span class="text-slate-500">Max ₹2,00,000</span>
                        </div>
                        <input type="number" id="inpHomeLoan" value="120000" oninput="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-indigo-500 rounded-xl px-3 py-1.5 text-xs text-white font-mono">
                    </div>

                    <div>
                        <div class="flex justify-between text-xs text-slate-300 mb-1">
                            <span>Other Deductions (80CCD, 80E, 80G, 80TTA)</span>
                        </div>
                        <input type="number" id="inpOther" value="50000" oninput="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-indigo-500 rounded-xl px-3 py-1.5 text-xs text-white font-mono">
                    </div>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-800">
                <label class="block text-xs font-semibold text-slate-300 mb-1">TDS / TCS Already Deducted (₹)</label>
                <input type="number" id="inpTds" value="45000" oninput="calculateRegimes()" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-indigo-500 rounded-xl px-3 py-2 text-xs text-white font-mono">
            </div>
        </div>

        <!-- Regime Comparison Output Panel -->
        <div class="lg:col-span-7 space-y-6">

            <!-- Side by Side Comparison Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- New Tax Regime (Sec 115BAC) -->
                <div id="newRegimeCard" class="bg-gradient-to-b from-[#111827] to-[#151d30] border-2 border-emerald-500 rounded-2xl p-5 shadow-xl relative">
                    <div class="absolute top-3 right-3">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                            Recommended
                        </span>
                    </div>
                    <h4 class="text-sm font-black text-white flex items-center">
                        <i class="fa-solid fa-bolt text-emerald-400 mr-2"></i> New Regime (Sec 115BAC)
                    </h4>
                    <p class="text-[11px] text-slate-400 mt-0.5">Lower slabs • Standard deduction • No chapter VI-A</p>

                    <div class="mt-4 space-y-2 text-xs">
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Standard Deduction:</span>
                            <span id="resNewStdDed" class="font-mono text-white">₹75,000</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Taxable Income:</span>
                            <span id="resNewTaxable" class="font-mono text-white font-bold">₹14,25,000</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Basic Tax Before Cess:</span>
                            <span id="resNewBaseTax" class="font-mono text-white">₹1,27,500</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Section 87A Rebate:</span>
                            <span id="resNewRebate" class="font-mono text-emerald-400">₹0</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Health & Edu Cess (4%):</span>
                            <span id="resNewCess" class="font-mono text-white">₹5,100</span>
                        </div>
                        <div class="flex justify-between text-white font-bold py-2 text-sm bg-slate-900/60 px-3 rounded-xl border border-slate-800 mt-2">
                            <span>Total Tax Liability:</span>
                            <span id="resNewTotalTax" class="font-mono text-emerald-400 font-black">₹1,32,600</span>
                        </div>
                    </div>
                </div>

                <!-- Old Tax Regime -->
                <div id="oldRegimeCard" class="bg-[#111827] border border-slate-800 rounded-2xl p-5 shadow-xl">
                    <h4 class="text-sm font-black text-white flex items-center">
                        <i class="fa-solid fa-landmark text-amber-400 mr-2"></i> Old Tax Regime
                    </h4>
                    <p class="text-[11px] text-slate-400 mt-0.5">Slabs up to 30% • All 80C/80D/24b deductions applied</p>

                    <div class="mt-4 space-y-2 text-xs">
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Total Deductions:</span>
                            <span id="resOldDed" class="font-mono text-white">₹3,95,000</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Taxable Income:</span>
                            <span id="resOldTaxable" class="font-mono text-white font-bold">₹11,05,000</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Basic Tax Before Cess:</span>
                            <span id="resOldBaseTax" class="font-mono text-white">₹1,44,000</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Section 87A Rebate:</span>
                            <span id="resOldRebate" class="font-mono text-emerald-400">₹0</span>
                        </div>
                        <div class="flex justify-between text-slate-300 py-1 border-b border-slate-800">
                            <span>Health & Edu Cess (4%):</span>
                            <span id="resOldCess" class="font-mono text-white">₹5,760</span>
                        </div>
                        <div class="flex justify-between text-white font-bold py-2 text-sm bg-slate-900/60 px-3 rounded-xl border border-slate-800 mt-2">
                            <span>Total Tax Liability:</span>
                            <span id="resOldTotalTax" class="font-mono text-amber-400 font-black">₹1,49,760</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Savings Banner -->
            <div id="savingsBanner" class="p-4 rounded-2xl bg-gradient-to-r from-emerald-500/10 via-teal-500/10 to-indigo-500/10 border border-emerald-500/30 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-lg">
                        <i class="fa-solid fa-piggy-bank"></i>
                    </div>
                    <div>
                        <div class="text-xs text-slate-300 font-semibold" id="savingsAdvice">Client saves ₹17,160 under New Regime (Sec 115BAC)</div>
                        <div class="text-[11px] text-slate-400">Opting for default Section 115BAC reduces compliance and avoids deduction documentation.</div>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-xs text-slate-400 block">Net Tax Payable (After TDS)</span>
                    <span id="resNetPayable" class="text-base font-black text-white font-mono">₹87,600</span>
                </div>
            </div>

            <!-- Advance Tax 4-Quarter Schedule -->
            <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
                    <div>
                        <h4 class="text-sm font-bold text-white flex items-center">
                            <i class="fa-solid fa-calendar-days text-indigo-400 mr-2"></i> Section 208 Advance Tax 4-Quarter Installments
                        </h4>
                        <p class="text-[11px] text-slate-400">Applicable if net tax payable after TDS exceeds ₹10,000 to avoid interest u/s 234B & 234C.</p>
                    </div>
                    <span class="text-xs font-bold text-indigo-300 bg-indigo-500/10 border border-indigo-500/30 px-3 py-1 rounded-full">
                        FY 2025-26
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-[#0b0f19] p-3 rounded-xl border border-slate-800">
                        <div class="flex items-center justify-between text-[11px] text-slate-400 mb-1">
                            <span class="font-bold text-slate-300">Q1 Installment</span>
                            <span class="text-indigo-400 font-semibold">15%</span>
                        </div>
                        <div class="text-[10px] text-amber-400 mb-1.5">Due: 15 June 2025</div>
                        <div id="advQ1" class="text-sm font-black text-white font-mono">₹13,140</div>
                    </div>

                    <div class="bg-[#0b0f19] p-3 rounded-xl border border-slate-800">
                        <div class="flex items-center justify-between text-[11px] text-slate-400 mb-1">
                            <span class="font-bold text-slate-300">Q2 Installment</span>
                            <span class="text-indigo-400 font-semibold">30% (cum 45%)</span>
                        </div>
                        <div class="text-[10px] text-amber-400 mb-1.5">Due: 15 Sept 2025</div>
                        <div id="advQ2" class="text-sm font-black text-white font-mono">₹26,280</div>
                    </div>

                    <div class="bg-[#0b0f19] p-3 rounded-xl border border-slate-800">
                        <div class="flex items-center justify-between text-[11px] text-slate-400 mb-1">
                            <span class="font-bold text-slate-300">Q3 Installment</span>
                            <span class="text-indigo-400 font-semibold">30% (cum 75%)</span>
                        </div>
                        <div class="text-[10px] text-amber-400 mb-1.5">Due: 15 Dec 2025</div>
                        <div id="advQ3" class="text-sm font-black text-white font-mono">₹26,280</div>
                    </div>

                    <div class="bg-[#0b0f19] p-3 rounded-xl border border-slate-800">
                        <div class="flex items-center justify-between text-[11px] text-slate-400 mb-1">
                            <span class="font-bold text-slate-300">Q4 Installment</span>
                            <span class="text-indigo-400 font-semibold">25% (cum 100%)</span>
                        </div>
                        <div class="text-[10px] text-amber-400 mb-1.5">Due: 15 March 2026</div>
                        <div id="advQ4" class="text-sm font-black text-white font-mono">₹21,900</div>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<script>
function fmtInr(n) {
    return '₹' + Math.round(n).toLocaleString('en-IN');
}

function computeNewRegimeTax(income, isSalaried) {
    const stdDed = isSalaried ? 75000 : 0;
    const taxable = Math.max(0, income - stdDed);

    // FY 2024-25/2025-26 slabs:
    // 0 - 3L: Nil
    // 3L - 7L: 5%
    // 7L - 10L: 10%
    // 10L - 12L: 15%
    // 12L - 15L: 20%
    // > 15L: 30%
    let tax = 0;
    if (taxable > 1500000) {
        tax += (taxable - 1500000) * 0.30;
        tax += 300000 * 0.20; // 12 to 15L = 60,000
        tax += 200000 * 0.15; // 10 to 12L = 30,000
        tax += 300000 * 0.10; // 7 to 10L = 30,000
        tax += 400000 * 0.05; // 3 to 7L = 20,000
    } else if (taxable > 1200000) {
        tax += (taxable - 1200000) * 0.20;
        tax += 200000 * 0.15;
        tax += 300000 * 0.10;
        tax += 400000 * 0.05;
    } else if (taxable > 1000000) {
        tax += (taxable - 1000000) * 0.15;
        tax += 300000 * 0.10;
        tax += 400000 * 0.05;
    } else if (taxable > 700000) {
        tax += (taxable - 700000) * 0.10;
        tax += 400000 * 0.05;
    } else if (taxable > 300000) {
        tax += (taxable - 300000) * 0.05;
    }

    // 87A rebate: taxable up to 7,00,000 is zero tax
    let rebate = 0;
    if (taxable <= 700000) {
        rebate = tax;
        tax = 0;
    }

    const cess = Math.round(tax * 0.04);
    const total = tax + cess;

    return { stdDed, taxable, baseTax: tax + rebate, rebate, cess, total };
}

function computeOldRegimeTax(income, isSalaried, ded80C, ded80D, homeLoan, otherDed) {
    const stdDed = isSalaried ? 50000 : 0;
    const totalDeductions = stdDed + Math.min(150000, ded80C) + ded80D + Math.min(200000, homeLoan) + otherDed;
    const taxable = Math.max(0, income - totalDeductions);

    // Old slabs:
    // 0 - 2.5L: Nil
    // 2.5L - 5L: 5%
    // 5L - 10L: 20%
    // > 10L: 30%
    let tax = 0;
    if (taxable > 1000000) {
        tax += (taxable - 1000000) * 0.30;
        tax += 500000 * 0.20; // 1,00,000
        tax += 250000 * 0.05; // 12,500
    } else if (taxable > 500000) {
        tax += (taxable - 500000) * 0.20;
        tax += 250000 * 0.05;
    } else if (taxable > 250000) {
        tax += (taxable - 250000) * 0.05;
    }

    // 87A rebate for Old regime: taxable <= 5,00,000 is zero tax (max 12,500)
    let rebate = 0;
    if (taxable <= 500000) {
        rebate = tax;
        tax = 0;
    }

    const cess = Math.round(tax * 0.04);
    const total = tax + cess;

    return { totalDeductions, taxable, baseTax: tax + rebate, rebate, cess, total };
}

function calculateRegimes() {
    const income = parseFloat(document.getElementById('inpIncome').value) || 0;
    const isSalaried = document.getElementById('inpSalaried').value === 'yes';
    const ded80C = parseFloat(document.getElementById('inp80C').value) || 0;
    const ded80D = parseFloat(document.getElementById('inp80D').value) || 0;
    const homeLoan = parseFloat(document.getElementById('inpHomeLoan').value) || 0;
    const otherDed = parseFloat(document.getElementById('inpOther').value) || 0;
    const tds = parseFloat(document.getElementById('inpTds').value) || 0;

    const resNew = computeNewRegimeTax(income, isSalaried);
    const resOld = computeOldRegimeTax(income, isSalaried, ded80C, ded80D, homeLoan, otherDed);

    // Update New UI
    document.getElementById('resNewStdDed').innerText = fmtInr(resNew.stdDed);
    document.getElementById('resNewTaxable').innerText = fmtInr(resNew.taxable);
    document.getElementById('resNewBaseTax').innerText = fmtInr(resNew.baseTax);
    document.getElementById('resNewRebate').innerText = fmtInr(resNew.rebate);
    document.getElementById('resNewCess').innerText = fmtInr(resNew.cess);
    document.getElementById('resNewTotalTax').innerText = fmtInr(resNew.total);

    // Update Old UI
    document.getElementById('resOldDed').innerText = fmtInr(resOld.totalDeductions);
    document.getElementById('resOldTaxable').innerText = fmtInr(resOld.taxable);
    document.getElementById('resOldBaseTax').innerText = fmtInr(resOld.baseTax);
    document.getElementById('resOldRebate').innerText = fmtInr(resOld.rebate);
    document.getElementById('resOldCess').innerText = fmtInr(resOld.cess);
    document.getElementById('resOldTotalTax').innerText = fmtInr(resOld.total);

    // Savings & recommendation
    const newCard = document.getElementById('newRegimeCard');
    const oldCard = document.getElementById('oldRegimeCard');
    const advice = document.getElementById('savingsAdvice');
    const diff = Math.abs(resNew.total - resOld.total);

    let chosenTax = resNew.total;

    if (resNew.total <= resOld.total) {
        newCard.className = 'bg-gradient-to-b from-[#111827] to-[#151d30] border-2 border-emerald-500 rounded-2xl p-5 shadow-xl relative';
        oldCard.className = 'bg-[#111827] border border-slate-800 rounded-2xl p-5 shadow-xl';
        advice.innerHTML = `Client saves <strong>${fmtInr(diff)}</strong> under <span class="text-emerald-400">New Regime (Sec 115BAC)</span>`;
        chosenTax = resNew.total;
    } else {
        oldCard.className = 'bg-gradient-to-b from-[#111827] to-[#151d30] border-2 border-amber-500 rounded-2xl p-5 shadow-xl relative';
        newCard.className = 'bg-[#111827] border border-slate-800 rounded-2xl p-5 shadow-xl';
        advice.innerHTML = `Client saves <strong>${fmtInr(diff)}</strong> under <span class="text-amber-400">Old Tax Regime</span>`;
        chosenTax = resOld.total;
    }

    const netPayable = Math.max(0, chosenTax - tds);
    document.getElementById('resNetPayable').innerText = fmtInr(netPayable);

    // Advance tax schedule (15%, 30%, 30%, 25%)
    if (netPayable > 10000) {
        document.getElementById('advQ1').innerText = fmtInr(netPayable * 0.15);
        document.getElementById('advQ2').innerText = fmtInr(netPayable * 0.30);
        document.getElementById('advQ3').innerText = fmtInr(netPayable * 0.30);
        document.getElementById('advQ4').innerText = fmtInr(netPayable * 0.25);
    } else {
        document.getElementById('advQ1').innerText = '₹0 (Not Req)';
        document.getElementById('advQ2').innerText = '₹0 (Not Req)';
        document.getElementById('advQ3').innerText = '₹0 (Not Req)';
        document.getElementById('advQ4').innerText = '₹0 (Not Req)';
    }
}

function loadClientPreset(clientId) {
    calculateRegimes();
}

document.addEventListener('DOMContentLoaded', calculateRegimes);
</script>
@endsection
