@extends('ca.layout')

@section('title', 'GSTR-2B vs Books Purchase Reconciliation | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-teal-500/10 text-teal-300 border border-teal-500/30">
                    Section 16(2)(aa) & Rule 36(4) Compliance
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-code-compare text-teal-400 mr-2.5 text-lg"></i> GSTR-2B vs Books Purchase Reconciliation Hub
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Automatically match purchase registers with GSTR-2B, identify missing vendor bills, and prevent ineligible ITC claims.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="document.getElementById('uploadReconModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 shadow-lg shadow-teal-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                <span>Upload GSTR-2B (JSON / Excel)</span>
            </button>
        </div>
    </div>

    <!-- Client Filter & Period Selector -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form action="{{ route('ca.reconciliation.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div>
                <select name="client_id" onchange="this.form.submit()" class="bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" {{ ($selectedClient && $selectedClient->id === $c->id) ? 'selected' : '' }}>
                            {{ $c->client_name }} ({{ $c->gstin ?: 'No GSTIN' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select class="bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-slate-300">
                    <option>November 2026 (Active Return Period)</option>
                    <option>October 2026</option>
                    <option>September 2026</option>
                    <option>Q2 (Jul - Sep 2026)</option>
                </select>
            </div>
        </form>

        <div class="text-xs text-slate-400 flex items-center">
            <span class="w-2 h-2 rounded-full bg-emerald-400 mr-2 animate-pulse"></span>
            <span>Live Books Synced from TaxKrit Invoicing</span>
        </div>
    </div>

    <!-- Reconciliation Stat Cards -->
    @php $sum = $demoRecon['summary']; @endphp
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-[#111827] border border-slate-800 rounded-xl p-4">
            <div class="text-[10px] uppercase font-bold text-slate-400">Books Total ITC</div>
            <div class="text-lg font-black text-white mt-1">₹{{ number_format($sum['total_books_itc'], 2) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Recorded in accounting</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-xl p-4">
            <div class="text-[10px] uppercase font-bold text-slate-400">GSTR-2B Available</div>
            <div class="text-lg font-black text-teal-300 mt-1">₹{{ number_format($sum['total_gstr2b_itc'], 2) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Filed by vendors</div>
        </div>

        <div class="bg-[#111827] border border-emerald-500/30 bg-emerald-500/5 rounded-xl p-4">
            <div class="text-[10px] uppercase font-bold text-emerald-400">Eligible Matched ITC</div>
            <div class="text-lg font-black text-emerald-400 mt-1">₹{{ number_format($sum['matched_itc'], 2) }}</div>
            <div class="text-[10px] text-emerald-400/80 mt-0.5">{{ $sum['match_percentage'] }}% Safe to Claim in 3B</div>
        </div>

        <div class="bg-[#111827] border border-rose-500/30 bg-rose-500/5 rounded-xl p-4">
            <div class="text-[10px] uppercase font-bold text-rose-400">Missing in GSTR-2B</div>
            <div class="text-lg font-black text-rose-400 mt-1">₹{{ number_format($sum['missing_in_2b'], 2) }}</div>
            <div class="text-[10px] text-rose-400/80 mt-0.5">Vendor Non-Filing Alert</div>
        </div>

        <div class="bg-[#111827] border border-amber-500/30 bg-amber-500/5 rounded-xl p-4">
            <div class="text-[10px] uppercase font-bold text-amber-400">Ineligible / Blocked (17(5))</div>
            <div class="text-lg font-black text-amber-400 mt-1">₹{{ number_format($sum['ineligible_17_5'], 2) }}</div>
            <div class="text-[10px] text-amber-400/80 mt-0.5">Excluded from GSTR-3B</div>
        </div>
    </div>

    <!-- Reconciliation Data Table -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
        <div class="p-4 bg-[#0b0f19] border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div class="font-bold text-white uppercase tracking-wider flex items-center">
                <i class="fa-solid fa-list-check text-teal-400 mr-2"></i> Inward Invoices Reconciliation Audit
            </div>
            <div class="text-[11px] text-slate-400">
                Rule 36(4): ITC strictly restricted to tax invoices auto-populated in GSTR-2B.
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300 divide-y divide-slate-800/80">
                <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Supplier Name & GSTIN</th>
                        <th class="px-3 py-3">Invoice No & Date</th>
                        <th class="px-3 py-3 text-right">Books Taxable</th>
                        <th class="px-3 py-3 text-right">Books ITC</th>
                        <th class="px-3 py-3 text-right">GSTR-2B ITC</th>
                        <th class="px-3 py-3 text-center">Recon Status</th>
                        <th class="px-4 py-3">Audit Action / Followup</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono text-[11px]">
                    @foreach($demoRecon['records'] as $r)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="px-4 py-3 font-sans">
                                <div class="font-bold text-white">{{ $r['supplier_name'] }}</div>
                                <div class="text-[10px] text-teal-300 font-mono">{{ $r['supplier_gstin'] }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-bold text-slate-200">{{ $r['invoice_no'] }}</div>
                                <div class="text-[10px] text-slate-500 font-sans">{{ $r['invoice_date'] }}</div>
                            </td>
                            <td class="px-3 py-3 text-right font-sans">₹{{ number_format($r['books_taxable'], 2) }}</td>
                            <td class="px-3 py-3 text-right font-sans font-bold text-white">₹{{ number_format($r['books_itc'], 2) }}</td>
                            <td class="px-3 py-3 text-right font-sans font-bold {{ $r['gstr2b_itc'] > 0 ? 'text-teal-300' : 'text-slate-600' }}">
                                ₹{{ number_format($r['gstr2b_itc'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-center font-sans">
                                @if($r['status'] === 'MATCHED')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        Matched (OK)
                                    </span>
                                @elseif($r['status'] === 'MISSING_IN_2B')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                        Missing in 2B
                                    </span>
                                @elseif($r['status'] === 'TAX_MISMATCH')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                        Diff Mismatch
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-800 text-slate-400 border border-slate-700">
                                        Blocked Sec 17(5)
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-sans text-xs">
                                <span class="text-slate-300">{{ $r['itc_action'] }}</span>
                                @if($r['status'] === 'MISSING_IN_2B' || $r['status'] === 'TAX_MISMATCH')
                                    <button type="button" onclick="alert('Vendor Reminder Drafted:\n\nDear {{ $r['supplier_name'] }},\nInvoice #{{ $r['invoice_no'] }} of ₹{{ number_format($r['books_itc'], 0) }} ITC is not appearing in GSTR-2B. Please upload in your GSTR-1 immediately to avoid ITC disallowance.')" class="ml-2 inline-flex items-center text-[10px] font-bold text-teal-400 hover:text-teal-300 underline">
                                        <i class="fa-brands fa-whatsapp mr-1 text-emerald-400"></i> Send Notice
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal: Upload GSTR-2B -->
<div id="uploadReconModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#111827] border border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
            <h3 class="text-base font-bold text-white flex items-center">
                <i class="fa-solid fa-file-import text-teal-400 mr-2"></i> Import GSTR-2B File
            </h3>
            <button onclick="document.getElementById('uploadReconModal').classList.add('hidden')" class="text-slate-400 hover:text-white">&times;</button>
        </div>
        <form onsubmit="event.preventDefault(); alert('GSTR-2B file uploaded & reconciled against Books Purchase Register.'); document.getElementById('uploadReconModal').classList.add('hidden');" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Target Client Portfolio</label>
                <select class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white">
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->client_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">GSTR-2B File (.json or .xlsx downloaded from GST Portal)</label>
                <div class="border-2 border-dashed border-slate-700 hover:border-teal-500 rounded-xl p-5 text-center cursor-pointer">
                    <i class="fa-solid fa-file-arrow-up text-teal-400 text-2xl mb-1"></i>
                    <div class="text-xs text-slate-300 font-semibold">Select GSTR-2B JSON or Excel</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">Supports direct GSTN portal downloads</div>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-800 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('uploadReconModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs bg-slate-800 text-slate-400">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-teal-600 hover:bg-teal-500 text-white">Execute Reconciliation</button>
            </div>
        </form>
    </div>
</div>
@endsection
