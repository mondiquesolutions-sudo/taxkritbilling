@extends('layouts.app')
@section('title', 'GST Management - GSTR-1, GSTR-2, GSTR-3B Reports, ITC & Return Filing')

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'gstr3b' }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">GST Compliance Center (GSTR-1, GSTR-2, GSTR-3B & ITC Set-Off)</h1>
            <p class="text-sm text-slate-500">GSTIN: <span class="font-mono font-bold text-indigo-700">{{ $business->gstin }}</span> | Period: {{ $startDate }} to {{ $endDate }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('gst.center') }}" class="flex items-center gap-1.5">
                <input type="date" name="start_date" value="{{ $startDate }}" class="border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs">
                <input type="date" name="end_date" value="{{ $endDate }}" class="border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white font-semibold rounded-lg hover:bg-slate-800 transition">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
            </form>

            {{-- PDF Export Buttons --}}
            <div class="inline-flex rounded-lg shadow-sm border border-rose-200 overflow-hidden bg-rose-50" role="group">
                <span class="px-2.5 py-1.5 text-rose-800 font-bold bg-rose-100 flex items-center gap-1">
                    <i class="fa-solid fa-file-pdf text-rose-600"></i> PDF:
                </span>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'pdf', 'return_type' => 'GSTR-1']) }}"
                   class="px-2.5 py-1.5 text-rose-700 hover:bg-rose-200 font-semibold border-r border-rose-200 transition" title="Export GSTR-1 as PDF">
                    GSTR-1
                </a>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'pdf', 'return_type' => 'GSTR-3B']) }}"
                   class="px-2.5 py-1.5 text-rose-700 hover:bg-rose-200 font-semibold border-r border-rose-200 transition" title="Export GSTR-3B as PDF">
                    GSTR-3B
                </a>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'pdf', 'return_type' => 'ALL']) }}"
                   class="px-2.5 py-1.5 text-rose-900 bg-rose-200/80 hover:bg-rose-300 font-bold transition" title="Export All GST Returns as PDF">
                    Complete PDF
                </a>
            </div>

            {{-- Excel Export Buttons --}}
            <div class="inline-flex rounded-lg shadow-sm border border-emerald-200 overflow-hidden bg-emerald-50" role="group">
                <span class="px-2.5 py-1.5 text-emerald-800 font-bold bg-emerald-100 flex items-center gap-1">
                    <i class="fa-solid fa-file-excel text-emerald-600"></i> Excel:
                </span>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'excel', 'return_type' => 'GSTR-1']) }}"
                   class="px-2.5 py-1.5 text-emerald-700 hover:bg-emerald-200 font-semibold border-r border-emerald-200 transition" title="Export GSTR-1 as Excel">
                    GSTR-1
                </a>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'excel', 'return_type' => 'GSTR-3B']) }}"
                   class="px-2.5 py-1.5 text-emerald-700 hover:bg-emerald-200 font-semibold border-r border-emerald-200 transition" title="Export GSTR-3B as Excel">
                    GSTR-3B
                </a>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'excel', 'return_type' => 'ALL']) }}"
                   class="px-2.5 py-1.5 text-emerald-900 bg-emerald-200/80 hover:bg-emerald-300 font-bold transition" title="Export All GST Returns as Excel">
                    All Excel (.xls)
                </a>
            </div>

            {{-- Government JSON Portal Upload --}}
            <div class="inline-flex rounded-lg shadow-sm border border-indigo-200 overflow-hidden bg-indigo-50" role="group">
                <span class="px-2 py-1.5 text-indigo-800 font-bold bg-indigo-100 flex items-center gap-1">
                    <i class="fa-solid fa-code text-indigo-600"></i> JSON:
                </span>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'json', 'return_type' => 'GSTR-1']) }}"
                   class="px-2 py-1.5 text-indigo-700 hover:bg-indigo-200 font-semibold border-r border-indigo-200 transition">
                    GSTR-1
                </a>
                <a href="{{ route('gst.center', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'json', 'return_type' => 'GSTR-3B']) }}"
                   class="px-2 py-1.5 text-indigo-700 hover:bg-indigo-200 font-semibold transition">
                    GSTR-3B
                </a>
            </div>
        </div>
    </div>

    <!-- Tabs: GSTR-3B, GSTR-1, GSTR-2, Filed Returns Archive -->
    <div class="flex flex-wrap gap-2 border-b pb-3">
        <button @click="activeTab = 'gstr3b'" :class="activeTab === 'gstr3b' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            GSTR-3B (Monthly Summary & Rule 88A ITC Set-Off)
        </button>
        <button @click="activeTab = 'gstr1'" :class="activeTab === 'gstr1' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            GSTR-1 (Outward Supplies: B2B, B2CL, B2CS, CDNR, HSN)
        </button>
        <button @click="activeTab = 'gstr2'" :class="activeTab === 'gstr2' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            GSTR-2 (Inward Purchase Register & Eligible ITC)
        </button>
        <button @click="activeTab = 'filings'" :class="activeTab === 'filings' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            Filed GST Returns Archive ({{ $filings->count() }})
        </button>
    </div>

    <!-- TAB 1: GSTR-3B CONSOLIDATED RETURN & NET TAX PAYABLE -->
    <div x-show="activeTab === 'gstr3b'" class="space-y-6">
        @php
            $t31 = $gstr3b['table_3_1_outward_supplies'];
            $t4  = $gstr3b['table_4_eligible_itc'];
            $t61 = $gstr3b['table_6_1_tax_payment_summary'];
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-bold uppercase text-slate-400">Table 3.1: Outward Output GST Liability</div>
                <div class="text-2xl font-black text-slate-900 mt-1 font-mono">₹{{ number_format($t31['total_tax'], 2) }}</div>
                <div class="text-xs text-slate-500 mt-2 font-mono">
                    IGST: ₹{{ number_format($t31['igst'], 2) }} | CGST: ₹{{ number_format($t31['cgst'], 2) }} | SGST: ₹{{ number_format($t31['sgst'], 2) }}
                </div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-bold uppercase text-emerald-600">Table 4: Eligible Input Tax Credit (ITC)</div>
                <div class="text-2xl font-black text-emerald-600 mt-1 font-mono">₹{{ number_format($t4['total_itc'], 2) }}</div>
                <div class="text-xs text-slate-500 mt-2 font-mono">
                    IGST: ₹{{ number_format($t4['igst'], 2) }} | CGST: ₹{{ number_format($t4['cgst'], 2) }} | SGST: ₹{{ number_format($t4['sgst'], 2) }}
                </div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-indigo-200 bg-indigo-50/40 shadow-sm">
                <div class="text-xs font-bold uppercase text-indigo-800">Table 6.1: Net Cash Tax Payable (After ITC Set-off)</div>
                <div class="text-2xl font-black text-indigo-900 mt-1 font-mono">₹{{ number_format($t61['total_net_cash_tax_payable'], 2) }}</div>
                <div class="text-xs text-indigo-700 mt-2 font-mono">
                    IGST: ₹{{ number_format($t61['cash_payable_igst'], 2) }} | CGST: ₹{{ number_format($t61['cash_payable_cgst'], 2) }} | SGST: ₹{{ number_format($t61['cash_payable_sgst'], 2) }}
                </div>
            </div>
        </div>

        <!-- File Return Form -->
        <form action="{{ route('gst.file-return') }}" method="POST" class="bg-white p-5 rounded-2xl border border-slate-200 flex flex-wrap items-end justify-between gap-4 text-sm">
            @csrf
            <input type="hidden" name="start_date" value="{{ $startDate }}">
            <input type="hidden" name="end_date" value="{{ $endDate }}">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Return Type</label>
                <select name="return_type" class="border rounded-lg px-3 py-2">
                    <option value="GSTR-3B">GSTR-3B</option>
                    <option value="GSTR-1">GSTR-1</option>
                    <option value="GSTR-2">GSTR-2</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Return Period (MMYYYY)</label>
                <input type="text" name="return_period" value="{{ date('mY') }}" class="border rounded-lg px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Financial Year</label>
                <input type="text" name="financial_year" value="2026-27" class="border rounded-lg px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">ARN Number (Optional)</label>
                <input type="text" name="arn_number" placeholder="Auto-generated if blank" class="border rounded-lg px-3 py-2 font-mono">
            </div>
            <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl">
                <i class="fa-solid fa-check-double mr-1.5"></i> File & Archive GST Return
            </button>
        </form>
    </div>

    <!-- TAB 2: GSTR-1 OUTWARD SUPPLIES & HSN SUMMARY -->
    <div x-show="activeTab === 'gstr1'" class="space-y-6" style="display: none;">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-bold text-slate-800 mb-3">Table 4A: B2B Invoices (Registered Buyers with GSTIN)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                        <tr>
                            <th class="p-2.5">Buyer GSTIN</th>
                            <th class="p-2.5">Party Name</th>
                            <th class="p-2.5">Invoice No & Date</th>
                            <th class="p-2.5">Place of Supply</th>
                            <th class="p-2.5 text-right">Taxable Value</th>
                            <th class="p-2.5 text-right">IGST</th>
                            <th class="p-2.5 text-right">CGST</th>
                            <th class="p-2.5 text-right">SGST</th>
                            <th class="p-2.5 text-right">Invoice Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($gstr1['b2b_invoices'] as $row)
                            <tr>
                                <td class="p-2.5 font-mono font-bold text-indigo-700">{{ $row['ctin'] }}</td>
                                <td class="p-2.5 font-semibold">{{ $row['party_name'] }}</td>
                                <td class="p-2.5 font-mono">{{ $row['invoice_number'] }} ({{ $row['invoice_date'] }})</td>
                                <td class="p-2.5">{{ $row['pos'] }}</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($row['taxable_value'], 2) }}</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($row['igst'], 2) }}</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($row['cgst'], 2) }}</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($row['sgst'], 2) }}</td>
                                <td class="p-2.5 text-right font-mono font-bold">₹{{ number_format($row['invoice_value'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-bold text-slate-800 mb-3">Table 12: HSN-Wise Summary of Outward Supplies</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                        <tr>
                            <th class="p-2.5">HSN / SAC Code</th>
                            <th class="p-2.5">UQC</th>
                            <th class="p-2.5 text-right">Total Qty</th>
                            <th class="p-2.5 text-right">GST Rate</th>
                            <th class="p-2.5 text-right">Taxable Value</th>
                            <th class="p-2.5 text-right">IGST</th>
                            <th class="p-2.5 text-right">CGST</th>
                            <th class="p-2.5 text-right">SGST</th>
                            <th class="p-2.5 text-right">Total Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($gstr1['hsn_summary'] as $hsn)
                            <tr>
                                <td class="p-2.5 font-mono font-bold">{{ $hsn->hsn_sac_code }}</td>
                                <td class="p-2.5 font-mono">{{ $hsn->uqc }}</td>
                                <td class="p-2.5 text-right font-mono">{{ number_format($hsn->total_quantity, 2) }}</td>
                                <td class="p-2.5 text-right font-mono">{{ number_format($hsn->gst_rate, 1) }}%</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($hsn->total_taxable_value, 2) }}</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($hsn->total_igst, 2) }}</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($hsn->total_cgst, 2) }}</td>
                                <td class="p-2.5 text-right font-mono">₹{{ number_format($hsn->total_sgst, 2) }}</td>
                                <td class="p-2.5 text-right font-mono font-bold">₹{{ number_format($hsn->total_value, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: GSTR-2 INWARD SUPPLIES & INPUT TAX CREDIT -->
    <div x-show="activeTab === 'gstr2'" class="bg-white rounded-2xl border border-slate-200 p-5" style="display: none;">
        <h3 class="font-bold text-slate-800 mb-3">GSTR-2: Registered Supplier Purchase Bills & Input Tax Credit (ITC)</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                    <tr>
                        <th class="p-2.5">Supplier GSTIN</th>
                        <th class="p-2.5">Vendor Name</th>
                        <th class="p-2.5">Supplier Inv No</th>
                        <th class="p-2.5 text-right">Taxable Value</th>
                        <th class="p-2.5 text-right">ITC IGST</th>
                        <th class="p-2.5 text-right">ITC CGST</th>
                        <th class="p-2.5 text-right">ITC SGST</th>
                        <th class="p-2.5 text-right">Total Bill Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($gstr2['b2b_inward_supplies'] as $pur)
                        <tr>
                            <td class="p-2.5 font-mono font-bold text-emerald-700">{{ $pur['supplier_gstin'] }}</td>
                            <td class="p-2.5 font-semibold">{{ $pur['supplier_name'] }}</td>
                            <td class="p-2.5 font-mono">{{ $pur['supplier_invoice_no'] }} ({{ $pur['invoice_date'] }})</td>
                            <td class="p-2.5 text-right font-mono">₹{{ number_format($pur['taxable_value'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono">₹{{ number_format($pur['itc_igst'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono">₹{{ number_format($pur['itc_cgst'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono">₹{{ number_format($pur['itc_sgst'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono font-bold">₹{{ number_format($pur['total_invoice_value'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 4: FILED RETURNS ARCHIVE -->
    <div x-show="activeTab === 'filings'" class="bg-white rounded-2xl border border-slate-200 p-5" style="display: none;">
        <h3 class="font-bold text-slate-800 mb-3">Filed GST Returns History</h3>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                <tr>
                    <th class="p-2.5">Return Type</th>
                    <th class="p-2.5">Period / FY</th>
                    <th class="p-2.5">ARN Number</th>
                    <th class="p-2.5 text-right">Taxable Value</th>
                    <th class="p-2.5 text-right">Eligible ITC</th>
                    <th class="p-2.5 text-right">Net Cash Paid</th>
                    <th class="p-2.5">Filed At</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach($filings as $f)
                    <tr>
                        <td class="p-2.5 font-bold">{{ $f->return_type }}</td>
                        <td class="p-2.5 font-mono">{{ $f->return_period }} ({{ $f->financial_year }})</td>
                        <td class="p-2.5 font-mono text-indigo-700">{{ $f->arn_number }}</td>
                        <td class="p-2.5 text-right font-mono">₹{{ number_format($f->total_taxable_value, 2) }}</td>
                        <td class="p-2.5 text-right font-mono">₹{{ number_format($f->itc_eligible, 2) }}</td>
                        <td class="p-2.5 text-right font-mono font-bold">₹{{ number_format($f->net_tax_payable, 2) }}</td>
                        <td class="p-2.5">{{ $f->filed_at?->format('d M Y H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
