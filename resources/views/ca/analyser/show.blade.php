@extends('ca.layout')

@section('title', 'Audit Report: ' . $doc->document_name)

@section('content')
@php
    $ext = $doc->extracted_data ?? [];
    $analysis = $doc->analysis_result ?? [];
    $anomalies = $analysis['anomalies'] ?? [];
    $isMathOk = $analysis['math_verified'] ?? false;
@endphp

<div class="space-y-6">

    <!-- Top Action & Navigation Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div class="flex items-center space-x-3">
            <a href="{{ route('ca.analyser.index') }}" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center transition">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div>
                <div class="flex items-center space-x-2">
                    <h1 class="text-lg sm:text-xl font-black text-white truncate max-w-[340px] sm:max-w-md">
                        {{ $doc->document_name }}
                    </h1>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase border {{ $doc->risk_badge_class }}">
                        {{ $doc->risk_level }}
                    </span>
                </div>
                <div class="text-[11px] text-slate-400 mt-0.5 flex items-center space-x-2">
                    <span>Engine: <strong class="text-teal-400 font-mono">{{ $doc->ai_provider_used }}</strong></span>
                    <span>&bull;</span>
                    <span>Client: <strong class="text-white">{{ $doc->client->client_name ?? 'General Practice' }}</strong></span>
                    <span>&bull;</span>
                    <span>Audited on {{ $doc->created_at->format('d M Y, h:i A') }}</span>
                </div>
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-print text-xs"></i>
                <span>Print CA Note</span>
            </button>
            <a href="data:text/json;charset=utf-8,{{ rawurlencode(json_encode($doc, JSON_PRETTY_PRINT)) }}" download="TaxKrit-Audit-{{ $doc->id }}.json" class="px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-teal-600 hover:bg-teal-500 shadow-md shadow-teal-500/20 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-download text-xs"></i>
                <span>Export JSON</span>
            </a>
        </div>
    </div>

    <!-- AI Summary Callout (if available) -->
    @if(!empty($analysis['ai_summary']))
        <div class="p-4 rounded-2xl bg-gradient-to-r from-teal-500/10 via-emerald-500/10 to-transparent border border-teal-500/30 text-xs">
            <div class="font-bold text-teal-300 flex items-center mb-1">
                <i class="fa-solid fa-robot mr-2 text-sm"></i> Deep AI Executive Summary
            </div>
            <p class="text-slate-300 leading-relaxed">{{ $analysis['ai_summary'] }}</p>
        </div>
    @endif

    <!-- Audit Compliance & Discrepancy Status Banner -->
    <div class="p-5 rounded-2xl border {{ empty($anomalies) ? 'bg-emerald-500/10 border-emerald-500/30' : 'bg-rose-500/10 border-rose-500/30' }}">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start space-x-3">
                <div class="w-10 h-10 rounded-xl {{ empty($anomalies) ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400' }} flex items-center justify-center text-lg shrink-0 mt-0.5">
                    <i class="fa-solid {{ empty($anomalies) ? 'fa-circle-check' : 'fa-triangle-exclamation' }}"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold {{ empty($anomalies) ? 'text-emerald-300' : 'text-rose-300' }}">
                        {{ empty($anomalies) ? '100% Tax Compliant & Mathematically Verified' : 'Tax Discrepancy or Calculation Mismatch Detected' }}
                    </h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        {{ empty($anomalies) ? 'All GSTIN checksums, mathematical totals, and place of supply conditions passed.' : count($anomalies) . ' potential audit risk flags detected by TaxKrit Heuristics.' }}
                    </p>
                </div>
            </div>

            <div class="text-right self-start sm:self-center">
                <span class="px-3 py-1 rounded-full text-xs font-mono font-bold uppercase {{ empty($anomalies) ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-rose-500/20 text-rose-300 border border-rose-500/40' }}">
                    {{ $analysis['audit_status'] ?? (empty($anomalies) ? 'COMPLIANT' : 'DISCREPANCY_FLAGGED') }}
                </span>
            </div>
        </div>

        @if(!empty($anomalies))
            <div class="mt-4 pt-4 border-t border-rose-500/20 space-y-2">
                @foreach($anomalies as $anomaly)
                    <div class="flex items-start space-x-2 text-xs text-rose-200">
                        <i class="fa-solid fa-circle-exclamation text-rose-400 mt-0.5 shrink-0"></i>
                        <span>{{ $anomaly }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Key Extracted Values Row -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-[#111827] border border-slate-800 rounded-xl p-3.5">
            <div class="text-[10px] text-slate-400 font-semibold uppercase">Taxable Value</div>
            <div class="text-base font-black text-white mt-1">₹{{ number_format($ext['taxable_value'] ?? 0, 2) }}</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-xl p-3.5">
            <div class="text-[10px] text-slate-400 font-semibold uppercase">CGST</div>
            <div class="text-base font-bold text-slate-200 mt-1">₹{{ number_format($ext['cgst'] ?? 0, 2) }}</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-xl p-3.5">
            <div class="text-[10px] text-slate-400 font-semibold uppercase">SGST / UTGST</div>
            <div class="text-base font-bold text-slate-200 mt-1">₹{{ number_format($ext['sgst'] ?? 0, 2) }}</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-xl p-3.5">
            <div class="text-[10px] text-slate-400 font-semibold uppercase">IGST</div>
            <div class="text-base font-bold text-slate-200 mt-1">₹{{ number_format($ext['igst'] ?? 0, 2) }}</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-xl p-3.5">
            <div class="text-[10px] text-slate-400 font-semibold uppercase">Total Tax</div>
            <div class="text-base font-bold text-amber-400 mt-1">₹{{ number_format($ext['total_tax'] ?? 0, 2) }}</div>
        </div>

        <div class="bg-[#111827] border border-teal-500/40 bg-teal-500/5 rounded-xl p-3.5">
            <div class="text-[10px] text-teal-400 font-bold uppercase">Grand Total</div>
            <div class="text-lg font-black text-emerald-400 mt-0.5">₹{{ number_format($ext['total_amount'] ?? 0, 2) }}</div>
        </div>
    </div>

    <!-- Parties & Place of Supply Audit -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Supplier Box -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-3">
                <span class="text-xs font-bold text-white flex items-center">
                    <i class="fa-solid fa-building text-teal-400 mr-2"></i> Supplier / Seller Details
                </span>
                <span class="text-[10px] uppercase font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-300">
                    {{ $ext['supplier_state'] ?? 'State Unknown' }}
                </span>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-400">Supplier GSTIN:</span>
                    <span class="font-mono font-bold text-teal-300">{{ $ext['supplier_gstin'] ?? 'Not Extracted' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Derived PAN:</span>
                    <span class="font-mono text-slate-200">{{ $ext['supplier_pan'] ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Invoice Number:</span>
                    <span class="font-mono font-bold text-white">{{ $ext['invoice_no'] ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Invoice Date:</span>
                    <span class="text-slate-200">{{ $ext['invoice_date'] ?? 'N/A' }}</span>
                </div>
            </div>
        </div>

        <!-- Buyer Box -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-3">
                <span class="text-xs font-bold text-white flex items-center">
                    <i class="fa-solid fa-user-check text-blue-400 mr-2"></i> Buyer / Customer Details
                </span>
                <span class="text-[10px] uppercase font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-300">
                    {{ $ext['buyer_state'] ?? 'State Unknown' }}
                </span>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-400">Buyer GSTIN:</span>
                    <span class="font-mono font-bold text-blue-300">{{ $ext['buyer_gstin'] ?? 'Missing (Treated as B2C)' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Buyer PAN:</span>
                    <span class="font-mono text-slate-200">{{ $ext['buyer_pan'] ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Effective Tax Rate:</span>
                    <span class="font-bold text-amber-400">{{ $ext['effective_rate'] ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Supply Classification:</span>
                    <span class="font-semibold text-white">
                        {{ !empty($ext['is_interstate']) ? 'Inter-state (IGST Mandated)' : 'Intra-state (CGST + SGST)' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ITC Note -->
    <div class="p-4 rounded-xl bg-slate-800/40 border border-slate-700/60 text-xs flex items-center justify-between">
        <div class="flex items-center space-x-2.5">
            <i class="fa-solid fa-receipt text-teal-400 text-base"></i>
            <div>
                <span class="font-bold text-white">Input Tax Credit (ITC) Advisory:</span>
                <span class="text-slate-300 ml-1">{{ $analysis['itc_note'] ?? 'Check Section 16(2) compliance.' }}</span>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded text-[10px] font-bold uppercase {{ !empty($analysis['itc_eligible']) ? 'bg-emerald-500/20 text-emerald-400' : 'bg-amber-500/20 text-amber-400' }}">
            {{ !empty($analysis['itc_eligible']) ? 'ITC Claim Valid' : 'ITC Restricted' }}
        </span>
    </div>

    <!-- Bank Statement Records Table (if present) -->
    @if(!empty($ext['bank_records']) && is_array($ext['bank_records']))
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
            <h3 class="text-sm font-bold text-white mb-3 flex items-center">
                <i class="fa-solid fa-list-check text-teal-400 mr-2"></i> Extracted Statement Transactions
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px]">
                        <tr>
                            <th class="px-3 py-2">Date</th>
                            <th class="px-3 py-2">Description / Narration</th>
                            <th class="px-3 py-2">Type</th>
                            <th class="px-3 py-2 text-right">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach($ext['bank_records'] as $txn)
                            <tr>
                                <td class="px-3 py-2 font-mono text-slate-400">{{ $txn['date'] ?? '' }}</td>
                                <td class="px-3 py-2 text-white">{{ $txn['narration'] ?? '' }}</td>
                                <td class="px-3 py-2">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold font-mono {{ ($txn['type'] ?? '') === 'CR' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' }}">
                                        {{ $txn['type'] ?? 'DR' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-white">
                                    {{ number_format($txn['amount'] ?? 0, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Raw Text Accordion -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
        <details class="group">
            <summary class="flex items-center justify-between cursor-pointer text-xs font-bold text-slate-300 hover:text-white">
                <span class="flex items-center">
                    <i class="fa-solid fa-code text-teal-400 mr-2"></i> View Raw Extracted Text / OCR Buffer
                </span>
                <i class="fa-solid fa-chevron-down group-open:rotate-180 transition-transform text-xs text-slate-500"></i>
            </summary>
            <div class="mt-4 pt-3 border-t border-slate-800">
                <pre class="bg-[#0b0f19] border border-slate-800 rounded-xl p-4 text-[11px] font-mono text-slate-400 overflow-x-auto whitespace-pre-wrap max-h-64">{{ $doc->extracted_data['raw_text'] ?? ($doc->raw_text ?? 'Text buffer unavailable.') }}</pre>
            </div>
        </details>
    </div>

</div>
@endsection
