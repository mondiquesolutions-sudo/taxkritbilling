@extends('ca.layout')

@section('title', 'Executive Overview | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Welcome & Practice Header Banner -->
    <div class="bg-gradient-to-r from-[#111827] via-[#0f172a] to-[#134e4a]/30 border border-slate-800 rounded-2xl p-6 sm:p-8 relative overflow-hidden shadow-xl">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
            <div>
                <div class="flex items-center space-x-2 mb-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-teal-500/20 text-teal-300 border border-teal-500/40">
                        {{ $plan->name ?? 'CA Practice Pro' }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">ICAI: {{ $user->permissions_json['icai_reg_no'] ?? 'Practicing CA' }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                    Welcome, CA {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                    {{ $user->permissions_json['ca_firm_name'] ?? $user->company_name ?? 'Chartered Accountant & Tax Advisory' }}
                    &bull; Client Portfolios, CMA Bank Loans, Tax Audits, Income Tax & AI Document Verification.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('ca.analyser.index') }}" class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 shadow-lg shadow-teal-500/20 transition flex items-center space-x-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-xs animate-spin" style="animation-duration: 4s;"></i>
                    <span>AI Document Analyser</span>
                </a>
                <a href="{{ route('ca.cma.index') }}" class="px-4 py-2.5 rounded-xl font-bold text-xs text-emerald-300 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition flex items-center space-x-2">
                    <i class="fa-solid fa-file-invoice-dollar text-xs"></i>
                    <span>CMA Studio</span>
                </a>
                <a href="{{ route('ca.clients.index') }}" class="px-4 py-2.5 rounded-xl font-bold text-xs text-slate-200 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition flex items-center space-x-2">
                    <i class="fa-solid fa-user-plus text-xs text-teal-400"></i>
                    <span>Clients</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Complete CA Practice Modules Launcher -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        <a href="{{ route('ca.clients.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-teal-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-teal-500/10 text-teal-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-users"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">Clients</span>
            <span class="text-[10px] text-slate-400">{{ $clientsCount }} Assessees</span>
        </a>

        <a href="{{ route('ca.analyser.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-teal-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-teal-500/10 text-teal-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">AI Analyser</span>
            <span class="text-[10px] text-teal-400">Rule + Gemini</span>
        </a>

        <a href="{{ route('ca.cma.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-emerald-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">CMA Data</span>
            <span class="text-[10px] text-emerald-400">MPBF & PDF</span>
        </a>

        <a href="{{ route('ca.reconciliation.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-cyan-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-code-compare"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">GSTR-2B Recon</span>
            <span class="text-[10px] text-cyan-400">Rule 36(4) ITC</span>
        </a>

        <a href="{{ route('ca.tax-audit.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-rose-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">Tax Audit</span>
            <span class="text-[10px] text-rose-400">44AB / 3CD</span>
        </a>

        <a href="{{ route('ca.income-tax.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">Income Tax</span>
            <span class="text-[10px] text-indigo-400">115BAC & Adv</span>
        </a>

        <a href="{{ route('ca.tasks.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-violet-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-violet-500/10 text-violet-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-fingerprint"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">UDIN & Tasks</span>
            <span class="text-[10px] text-violet-400">Article Flow</span>
        </a>

        <a href="{{ route('ca.billing.index') }}" class="p-3 bg-[#111827] hover:bg-slate-800/80 border border-slate-800 hover:border-amber-500/50 rounded-2xl transition group text-center flex flex-col items-center">
            <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-base group-hover:scale-110 transition">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <span class="text-xs font-bold text-white mt-2">Fee Billing</span>
            <span class="text-[10px] text-amber-400">SAC 9982 Bill</span>
        </a>
    </div>

    <!-- Key Metrics Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Metric 1: Clients -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Active Clients</span>
                <div class="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-400 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-white">{{ $activeClients }}</div>
            <div class="text-[11px] text-slate-400 mt-1 flex items-center">
                <span class="text-emerald-400 font-bold mr-1">{{ $clientsCount }} total</span> on file
            </div>
        </div>

        <!-- Metric 2: AI Scans -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">AI Analyzed Docs</span>
                <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-file-invoice"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-white">{{ $documentsCount }}</div>
            <div class="text-[11px] text-slate-400 mt-1 flex items-center">
                <i class="fa-solid fa-bolt text-teal-400 mr-1 text-[10px]"></i> Rule Engine & AI active
            </div>
        </div>

        <!-- Metric 3: Pending Filings -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Pending Filings</span>
                <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-amber-400">{{ $pendingGstr1 + $pendingGstr3b }}</div>
            <div class="text-[11px] text-slate-400 mt-1 flex items-center space-x-2">
                <span>GSTR-1: <strong class="text-white">{{ $pendingGstr1 }}</strong></span>
                <span>&bull;</span>
                <span>3B: <strong class="text-white">{{ $pendingGstr3b }}</strong></span>
            </div>
        </div>

        <!-- Metric 4: Audit Discrepancies -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Flagged Anomalies</span>
                <div class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-400 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black {{ $discrepanciesCount > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                {{ $discrepanciesCount }}
            </div>
            <div class="text-[11px] text-slate-400 mt-1">
                {{ $discrepanciesCount > 0 ? 'Requires CA Audit Review' : 'Zero High-Risk Errors' }}
            </div>
        </div>
    </div>

    <!-- Main Content 2-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Column 1 & 2: Recent AI Document Analysis -->
        <div class="lg:col-span-2 bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
            <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-400 flex items-center justify-center">
                        <i class="fa-solid fa-magnifying-glass-chart"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-white">Recent AI Document Audits</h2>
                        <p class="text-[11px] text-slate-400">Invoices, bills & statements processed with tax heuristics</p>
                    </div>
                </div>
                <a href="{{ route('ca.analyser.index') }}" class="text-xs font-semibold text-teal-400 hover:text-teal-300">
                    Upload & Scan &rarr;
                </a>
            </div>

            @if($recentDocuments->isEmpty())
                <div class="text-center py-12 px-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-teal-500/10 border border-teal-500/20 text-teal-400 flex items-center justify-center text-2xl mb-3">
                        <i class="fa-solid fa-file-circle-check"></i>
                    </div>
                    <h3 class="text-sm font-bold text-white">No documents analyzed yet</h3>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1 mb-4">
                        Upload client tax invoices or bank statements to automatically detect tax rate mismatches, check ITC eligibility, and audit arithmetic.
                    </p>
                    <a href="{{ route('ca.analyser.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold bg-teal-600 hover:bg-teal-500 text-white transition">
                        <i class="fa-solid fa-plus mr-1.5"></i> Analyze First Document
                    </a>
                </div>
            @else
                <div class="divide-y divide-slate-800/80">
                    @foreach($recentDocuments as $doc)
                        @php
                            $ext = $doc->extracted_data ?? [];
                            $analysis = $doc->analysis_result ?? [];
                        @endphp
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-800/30 px-2 rounded-xl transition">
                            <div class="flex items-start space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-slate-800 flex items-center justify-center text-slate-300 shrink-0 mt-0.5">
                                    @if($doc->document_type === 'bank_statement')
                                        <i class="fa-solid fa-building-columns text-teal-400"></i>
                                    @else
                                        <i class="fa-solid fa-file-invoice text-blue-400"></i>
                                    @endif
                                </div>
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <a href="{{ route('ca.analyser.show', $doc->id) }}" class="text-sm font-bold text-white hover:text-teal-400 transition truncate max-w-[260px]">
                                            {{ $doc->document_name }}
                                        </a>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $doc->risk_badge_class }}">
                                            {{ $doc->risk_level }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-400 mt-0.5 flex flex-wrap items-center gap-2">
                                        <span>Client: <strong class="text-slate-300">{{ $doc->client->client_name ?? 'General Practice' }}</strong></span>
                                        <span>&bull;</span>
                                        <span>Inv: <span class="font-mono text-slate-300">{{ $ext['invoice_no'] ?? 'N/A' }}</span></span>
                                        <span>&bull;</span>
                                        <span>Total: <strong class="text-emerald-400">₹{{ number_format($ext['total_amount'] ?? 0, 2) }}</strong></span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center space-x-2 sm:self-center">
                                <a href="{{ route('ca.analyser.show', $doc->id) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition">
                                    View Audit Report &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Column 3: Compliance Calendar & Fast Client Launcher -->
        <div class="space-y-6">
            <!-- Statutory Filing Calendar -->
            <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
                    <h2 class="text-sm font-bold text-white flex items-center">
                        <i class="fa-solid fa-calendar-check text-teal-400 mr-2"></i> Tax Due Date Deadlines
                    </h2>
                    <span class="text-[10px] uppercase font-bold text-slate-400">{{ date('M Y') }}</span>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-800/40 border border-slate-700/50 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-white">GSTR-1 Monthly Return</div>
                            <div class="text-[11px] text-slate-400">Outward supplies for regular taxpayers</div>
                        </div>
                        <span class="px-2 py-1 rounded bg-teal-500/10 text-teal-400 font-bold border border-teal-500/20 text-[11px]">11th {{ date('M') }}</span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-800/40 border border-slate-700/50 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-white">GSTR-3B Summary Return</div>
                            <div class="text-[11px] text-slate-400">Tax liability & ITC payment</div>
                        </div>
                        <span class="px-2 py-1 rounded bg-amber-500/10 text-amber-400 font-bold border border-amber-500/20 text-[11px]">20th {{ date('M') }}</span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-800/40 border border-slate-700/50 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-white">TDS / TCS Deposit</div>
                            <div class="text-[11px] text-slate-400">Challan 281 Payment</div>
                        </div>
                        <span class="px-2 py-1 rounded bg-blue-500/10 text-blue-400 font-bold border border-blue-500/20 text-[11px]">7th {{ date('M') }}</span>
                    </div>
                </div>
            </div>

            <!-- Client Portfolio Snapshot -->
            <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
                    <h2 class="text-sm font-bold text-white flex items-center">
                        <i class="fa-solid fa-briefcase text-teal-400 mr-2"></i> Client Directory
                    </h2>
                    <a href="{{ route('ca.clients.index') }}" class="text-[11px] text-teal-400 hover:text-teal-300 font-bold">View All</a>
                </div>

                @if($recentClients->isEmpty())
                    <p class="text-xs text-slate-400 text-center py-4">No clients added yet.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach($recentClients as $client)
                            <a href="{{ route('ca.clients.show', $client->id) }}" class="block p-2.5 rounded-xl bg-slate-800/30 hover:bg-slate-800/70 border border-slate-800 transition">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-xs text-white truncate max-w-[170px]">{{ $client->client_name }}</div>
                                    <span class="text-[10px] font-mono {{ $client->gstr3b_status === 'filed' ? 'text-emerald-400' : 'text-amber-400' }}">
                                        3B: {{ strtoupper($client->gstr3b_status) }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 flex items-center justify-between">
                                    <span class="font-mono text-[10px]">{{ $client->gstin ?: ($client->pan_number ?: 'Unregistered') }}</span>
                                    <span>{{ $client->city ?: $client->state_name }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

    </div>

</div>
@endsection
