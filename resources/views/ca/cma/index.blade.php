@extends('ca.layout')

@section('title', 'CMA Data Reports & Bank Finance Suite | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Header Action Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                    Banking Credit Norms &bull; Tandon Committee MPBF
                </span>
                <span class="text-xs text-slate-400 font-mono">7-Year Comparative Analysis</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-file-invoice-dollar text-emerald-400 mr-2.5 text-lg"></i> CMA Data & Bank Working Capital Suite
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Credit Monitoring Arrangement (CMA) projections, MPBF calculation, Balance Sheet analysis & Ratio audit.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Download Full Report in PDF (Requested by User) -->
            <a href="{{ route('ca.cma.pdf') }}" target="_blank" class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-500 hover:to-amber-500 shadow-lg shadow-rose-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-file-pdf text-xs"></i>
                <span>Download Full Report in PDF</span>
            </a>

            <!-- Upload Button (Requested by User) -->
            <button onclick="document.getElementById('uploadCmaModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 shadow-lg shadow-emerald-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                <span>Upload Balance Sheet / CMA (PDF / Excel)</span>
            </button>

            <button onclick="window.print()" class="px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-print text-xs"></i>
                <span>Print CMA</span>
            </button>

            <button onclick="exportCmaTableToCsv()" class="px-3.5 py-2.5 rounded-xl text-xs font-bold text-teal-400 bg-teal-500/10 hover:bg-teal-500/20 border border-teal-500/30 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-file-excel text-xs"></i>
                <span>Export CSV</span>
            </button>
        </div>
    </div>

    <!-- Active Company Banner & Executive Summary -->
    <div class="bg-gradient-to-r from-[#111827] via-[#0f172a] to-[#064e3b]/30 border border-slate-800 rounded-2xl p-6 sm:p-7 shadow-xl relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
            <div>
                <div class="flex items-center space-x-2 mb-1.5">
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase bg-teal-500/20 text-teal-300 border border-teal-500/30">
                        {{ $abcFoodsData['constitution'] }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $abcFoodsData['location'] }} &bull; Ph: {{ $abcFoodsData['phone'] }}</span>
                </div>
                <h2 class="text-2xl font-black text-white tracking-tight">
                    {{ $abcFoodsData['company_name'] }}
                </h2>
                <div class="text-xs text-slate-300 mt-1 flex flex-wrap items-center gap-3">
                    <span>Proposed Working Capital Limit: <strong class="text-emerald-400 font-mono text-sm">{{ $abcFoodsData['proposed_wc_limit'] }}</strong></span>
                    <span>&bull;</span>
                    <span>Currency Unit: <strong class="text-slate-200">{{ $abcFoodsData['currency'] }}</strong></span>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-[#0b0f19]/80 border border-slate-800 rounded-xl p-3 text-center">
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">Current Ratio</div>
                    <div class="text-lg font-black text-emerald-400 mt-0.5">2.14</div>
                    <div class="text-[9px] text-slate-500">Benchmark &gt; 1.33</div>
                </div>

                <div class="bg-[#0b0f19]/80 border border-slate-800 rounded-xl p-3 text-center">
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">TOL / TNW</div>
                    <div class="text-lg font-black text-teal-300 mt-0.5">0.92</div>
                    <div class="text-[9px] text-slate-500">Leverage Safe</div>
                </div>

                <div class="bg-[#0b0f19]/80 border border-slate-800 rounded-xl p-3 text-center">
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">Net Sales (Y7)</div>
                    <div class="text-lg font-black text-white mt-0.5">₹45,719 L</div>
                    <div class="text-[9px] text-emerald-400">+27.5% YoY</div>
                </div>

                <div class="bg-[#0b0f19]/80 border border-slate-800 rounded-xl p-3 text-center">
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">PAT (Y7)</div>
                    <div class="text-lg font-black text-amber-400 mt-0.5">₹2,359 L</div>
                    <div class="text-[9px] text-slate-400">Margin 5.15%</div>
                </div>
            </div>
        </div>
    </div>

    <!-- CMA Form Selector Navigation Tabs -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-2 shadow-md flex items-center space-x-1 overflow-x-auto text-xs font-semibold">
        <button type="button" onclick="switchCmaTab('tab_form2')" id="btn_tab_form2" class="cma-tab-btn px-4 py-2 rounded-xl transition bg-teal-500/15 text-teal-300 border border-teal-500/30 whitespace-nowrap">
            <i class="fa-solid fa-file-invoice mr-1.5 text-xs"></i> Form II: Operating Statement (P&L)
        </button>
        <button type="button" onclick="switchCmaTab('tab_form3')" id="btn_tab_form3" class="cma-tab-btn px-4 py-2 rounded-xl transition text-slate-400 hover:text-white whitespace-nowrap">
            <i class="fa-solid fa-scale-balanced mr-1.5 text-xs"></i> Form III: Balance Sheet Analysis
        </button>
        <button type="button" onclick="switchCmaTab('tab_form4')" id="btn_tab_form4" class="cma-tab-btn px-4 py-2 rounded-xl transition text-slate-400 hover:text-white whitespace-nowrap">
            <i class="fa-solid fa-clock-rotate-left mr-1.5 text-xs"></i> Form IV: Holding Periods
        </button>
        <button type="button" onclick="switchCmaTab('tab_form5')" id="btn_tab_form5" class="cma-tab-btn px-4 py-2 rounded-xl transition text-slate-400 hover:text-white whitespace-nowrap">
            <i class="fa-solid fa-calculator mr-1.5 text-xs text-emerald-400"></i> Form V: MPBF Working Capital
        </button>
        <button type="button" onclick="switchCmaTab('tab_funds')" id="btn_tab_funds" class="cma-tab-btn px-4 py-2 rounded-xl transition text-slate-400 hover:text-white whitespace-nowrap">
            <i class="fa-solid fa-arrow-trend-up mr-1.5 text-xs"></i> Funds Flow Statement
        </button>
        <button type="button" onclick="switchCmaTab('tab_ratios')" id="btn_tab_ratios" class="cma-tab-btn px-4 py-2 rounded-xl transition text-slate-400 hover:text-white whitespace-nowrap">
            <i class="fa-solid fa-chart-line mr-1.5 text-xs text-amber-400"></i> Ratio Analysis
        </button>
    </div>

    <!-- MAIN DATA TABLE CONTAINER -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl shadow-2xl overflow-hidden" id="cmaTablePrintable">
        <div class="p-4 bg-[#0b0f19] border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                <span class="font-bold text-white uppercase tracking-wider" id="currentTabHeading">FORM II : OPERATING STATEMENT</span>
                <span class="text-slate-500 font-mono">(All Figures in {{ $abcFoodsData['currency'] }})</span>
            </div>
            <div class="text-[11px] text-slate-400">
                Audited (Y1-Y2) &bull; Estimated (Y3) &bull; Projected (Y4-Y7)
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300 divide-y divide-slate-800/80" id="mainCmaTable">
                <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px] tracking-wider sticky top-0">
                    <tr>
                        <th class="px-4 py-3 font-semibold min-w-[280px]">Particulars</th>
                        <th class="px-3 py-3 text-right font-semibold">31-Mar-19<br><span class="text-[9px] text-teal-400 normal-case">Year 1 (Audited)</span></th>
                        <th class="px-3 py-3 text-right font-semibold">31-Mar-20<br><span class="text-[9px] text-teal-400 normal-case">Year 2 (Audited)</span></th>
                        <th class="px-3 py-3 text-right font-semibold">31-Mar-21<br><span class="text-[9px] text-amber-400 normal-case">Year 3 (Estimated)</span></th>
                        <th class="px-3 py-3 text-right font-semibold">31-Mar-22<br><span class="text-[9px] text-slate-400 normal-case">Year 4 (Projected)</span></th>
                        <th class="px-3 py-3 text-right font-semibold">31-Mar-23<br><span class="text-[9px] text-slate-400 normal-case">Year 5 (Projected)</span></th>
                        <th class="px-3 py-3 text-right font-semibold">31-Mar-24<br><span class="text-[9px] text-slate-400 normal-case">Year 6 (Projected)</span></th>
                        <th class="px-3 py-3 text-right font-semibold">31-Mar-25<br><span class="text-[9px] text-emerald-400 normal-case">Year 7 (Projected)</span></th>
                    </tr>
                </thead>

                <!-- 1. Form II Body -->
                <tbody id="tab_form2_body" class="cma-tbody divide-y divide-slate-800/60 font-mono text-[11px]">
                    @foreach($abcFoodsData['form_2'] as $row)
                        <tr class="hover:bg-slate-800/40 transition {{ !empty($row['is_highlight']) ? 'bg-teal-500/10 text-teal-300 font-bold' : (!empty($row['is_header']) ? 'bg-[#0d1422] text-white font-bold' : '') }}">
                            <td class="px-4 py-2.5 font-sans {{ !empty($row['is_bold']) ? 'font-bold text-white' : 'text-slate-300' }}">
                                {{ $row['name'] }}
                            </td>
                            @foreach($row['vals'] as $v)
                                <td class="px-3 py-2.5 text-right {{ !empty($row['is_bold']) ? 'font-bold text-white' : '' }}">
                                    @if(is_numeric($v))
                                        {{ $v < 0 ? '(' . number_format(abs($v), 0) . ')' : number_format($v, 0) }}
                                    @else
                                        {{ $v }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>

                <!-- 2. Form III Body -->
                <tbody id="tab_form3_body" class="cma-tbody hidden divide-y divide-slate-800/60 font-mono text-[11px]">
                    @foreach($abcFoodsData['form_3'] as $row)
                        <tr class="hover:bg-slate-800/40 transition {{ !empty($row['is_highlight']) ? 'bg-emerald-500/10 text-emerald-300 font-bold' : (!empty($row['is_header']) ? 'bg-[#0d1422] text-white font-bold' : '') }}">
                            <td class="px-4 py-2.5 font-sans {{ !empty($row['is_bold']) ? 'font-bold text-white' : 'text-slate-300' }}">
                                {{ $row['name'] }}
                            </td>
                            @foreach($row['vals'] as $v)
                                <td class="px-3 py-2.5 text-right {{ !empty($row['is_bold']) ? 'font-bold text-white' : '' }}">
                                    @if(is_numeric($v))
                                        {{ $v < 0 ? '(' . number_format(abs($v), (is_float($v) ? 2 : 0)) . ')' : (is_float($v) ? number_format($v, 2) : number_format($v, 0)) }}
                                    @else
                                        {{ $v }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>

                <!-- 3. Form IV Body -->
                <tbody id="tab_form4_body" class="cma-tbody hidden divide-y divide-slate-800/60 font-mono text-[11px]">
                    @foreach($abcFoodsData['form_4'] as $row)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="px-4 py-2.5 font-sans font-medium text-slate-200">
                                {{ $row['name'] }}
                            </td>
                            @foreach($row['vals'] as $v)
                                <td class="px-3 py-2.5 text-right text-teal-300">
                                    {{ $v }} mos
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>

                <!-- 4. Form V MPBF Body -->
                <tbody id="tab_form5_body" class="cma-tbody hidden divide-y divide-slate-800/60 font-mono text-[11px]">
                    @foreach($abcFoodsData['form_5'] as $row)
                        <tr class="hover:bg-slate-800/40 transition {{ !empty($row['is_highlight']) ? 'bg-emerald-500/15 text-emerald-300 font-black text-xs' : (!empty($row['is_header']) ? 'bg-[#0d1422] text-white font-bold' : '') }}">
                            <td class="px-4 py-2.5 font-sans {{ !empty($row['is_bold']) ? 'font-bold text-white' : 'text-slate-300' }}">
                                {{ $row['name'] }}
                            </td>
                            @foreach($row['vals'] as $v)
                                <td class="px-3 py-2.5 text-right {{ !empty($row['is_bold']) ? 'font-bold' : '' }}">
                                    @if(is_numeric($v))
                                        ₹{{ number_format($v, 0) }}
                                    @else
                                        {{ $v }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>

                <!-- 5. Funds Flow Body -->
                <tbody id="tab_funds_body" class="cma-tbody hidden divide-y divide-slate-800/60 font-mono text-[11px]">
                    @foreach($abcFoodsData['funds_flow'] as $row)
                        <tr class="hover:bg-slate-800/40 transition {{ !empty($row['is_highlight']) ? 'bg-teal-500/10 text-teal-300 font-bold' : (!empty($row['is_header']) ? 'bg-[#0d1422] text-white font-bold' : '') }}">
                            <td class="px-4 py-2.5 font-sans {{ !empty($row['is_bold']) ? 'font-bold text-white' : 'text-slate-300' }}">
                                {{ $row['name'] }}
                            </td>
                            @foreach($row['vals'] as $v)
                                <td class="px-3 py-2.5 text-right {{ !empty($row['is_bold']) ? 'font-bold text-white' : '' }}">
                                    @if(is_numeric($v))
                                        {{ $v < 0 ? '(' . number_format(abs($v), 0) . ')' : number_format($v, 0) }}
                                    @else
                                        {{ $v }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>

                <!-- 6. Ratio Analysis Body -->
                <tbody id="tab_ratios_body" class="cma-tbody hidden divide-y divide-slate-800/60 font-mono text-[11px]">
                    @foreach($abcFoodsData['ratios'] as $row)
                        <tr class="hover:bg-slate-800/40 transition {{ !empty($row['is_highlight']) ? 'bg-amber-500/10 text-amber-300 font-bold' : '' }}">
                            <td class="px-4 py-2.5 font-sans {{ !empty($row['is_bold']) ? 'font-bold text-white' : 'text-slate-300' }}">
                                {{ $row['name'] }}
                            </td>
                            @foreach($row['vals'] as $v)
                                <td class="px-3 py-2.5 text-right {{ !empty($row['is_bold']) ? 'font-bold text-white' : '' }}">
                                    {{ $v }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Uploaded Reports Archive List (if any custom reports uploaded) -->
    @if(isset($cmaReports) && $cmaReports->isNotEmpty())
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
            <h3 class="text-sm font-bold text-white mb-4 flex items-center">
                <i class="fa-solid fa-folder-closed text-emerald-400 mr-2"></i> Client Uploaded CMA Files
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($cmaReports as $rep)
                    <div class="p-3.5 rounded-xl bg-slate-800/40 border border-slate-800 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-white truncate max-w-[180px]">{{ $rep->company_name }}</div>
                            <div class="text-[10px] text-slate-400">{{ $rep->created_at->format('d M Y') }} &bull; Limit: {{ $rep->formatted_wc_limit }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                            {{ $rep->status }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>

<!-- MODAL: UPLOAD CMA DOCUMENT (REQUESTED BY USER) -->
<div id="uploadCmaModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-[#111827] border border-slate-800 rounded-2xl w-full max-w-lg p-6 sm:p-8 shadow-2xl relative my-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-5">
            <div>
                <h3 class="text-base font-bold text-white flex items-center">
                    <i class="fa-solid fa-cloud-arrow-up text-emerald-400 mr-2 text-base"></i> Upload CMA Data Report
                </h3>
                <p class="text-xs text-slate-400">Upload bank projection spreadsheet (.xlsx, .csv) or signed CMA PDF.</p>
            </div>
            <button onclick="document.getElementById('uploadCmaModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl">&times;</button>
        </div>

        <form action="{{ route('ca.cma.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Company / Borrower Entity Name *</label>
                <input type="text" name="company_name" required placeholder="e.g. ABC Foods Pvt Ltd"
                    class="w-full bg-[#0b0f19] border border-slate-700 focus:border-emerald-500 rounded-xl px-3.5 py-2 text-xs text-white">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Constitution *</label>
                    <select name="constitution" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-emerald-500 rounded-xl px-3 py-2 text-xs text-slate-200">
                        <option value="Company (Pvt Ltd)">Company (Pvt Ltd)</option>
                        <option value="Public Ltd Company">Public Ltd Company</option>
                        <option value="Partnership Firm">Partnership Firm</option>
                        <option value="LLP">LLP</option>
                        <option value="Sole Proprietorship">Sole Proprietorship</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Proposed WC Limit (₹)</label>
                    <input type="number" step="0.01" name="proposed_wc_limit" placeholder="60000000"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-emerald-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Link to CA Client (Optional)</label>
                <select name="ca_client_id" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-emerald-500 rounded-xl px-3 py-2 text-xs text-slate-200">
                    <option value="">— General Borrower Portfolio —</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->client_name }} ({{ $c->gstin ?: 'No GSTIN' }})</option>
                    @endforeach
                </select>
            </div>

            <!-- File Upload Dropzone -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Select CMA File * (PDF / Excel / CSV / JSON)</label>
                <div class="border-2 border-dashed border-slate-700 hover:border-emerald-500/60 bg-[#0b0f19]/60 rounded-xl p-5 text-center cursor-pointer"
                     onclick="document.getElementById('cmaModalFileInput').click()">
                    <input type="file" id="cmaModalFileInput" name="cma_file" required accept=".pdf,.xlsx,.xls,.csv,.json" class="hidden"
                           onchange="document.getElementById('modalFileBadge').innerText = 'Selected: ' + this.files[0].name; document.getElementById('modalFileBadge').classList.remove('hidden')">
                    <i class="fa-solid fa-file-excel text-emerald-400 text-2xl mb-1.5"></i>
                    <div class="text-xs text-slate-300 font-semibold">Click to select CMA file or drag & drop</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">Maximum file size: 15MB</div>
                    <div id="modalFileBadge" class="hidden mt-2 text-xs font-mono text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/30"></div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Notes / Bank Name</label>
                <textarea name="notes" rows="2" placeholder="e.g. State Bank of India Cash Credit Renewal proposal..."
                    class="w-full bg-[#0b0f19] border border-slate-700 focus:border-emerald-500 rounded-xl px-3.5 py-2 text-xs text-white"></textarea>
            </div>

            <div class="pt-4 border-t border-slate-800 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('uploadCmaModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-400 bg-slate-800">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 shadow-lg shadow-emerald-500/20">
                    Upload & Process CMA
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const headings = {
        'tab_form2': 'FORM II : OPERATING STATEMENT (PROFIT & LOSS)',
        'tab_form3': 'FORM III : ANALYSIS OF BALANCE SHEET',
        'tab_form4': 'FORM IV : COMPARATIVE STATEMENT OF CURRENT ASSETS & LIABILITIES (HOLDING PERIODS)',
        'tab_form5': 'FORM V : COMPUTATION OF MAXIMUM PERMISSIBLE BANK FINANCE (MPBF)',
        'tab_funds': 'FORM V : FUNDS FLOW STATEMENT',
        'tab_ratios': 'COMPREHENSIVE RATIO ANALYSIS (SOLVENCY, LIQUIDITY & TURNOVER)',
    };

    function switchCmaTab(tabId) {
        // Hide all bodies
        document.querySelectorAll('.cma-tbody').forEach(el => el.classList.add('hidden'));
        // Show selected body
        const activeTbody = document.getElementById(tabId + '_body');
        if (activeTbody) activeTbody.classList.remove('hidden');

        // Reset buttons
        document.querySelectorAll('.cma-tab-btn').forEach(btn => {
            btn.className = 'cma-tab-btn px-4 py-2 rounded-xl transition text-slate-400 hover:text-white whitespace-nowrap';
        });

        // Set active button
        const activeBtn = document.getElementById('btn_' + tabId);
        if (activeBtn) {
            activeBtn.className = 'cma-tab-btn px-4 py-2 rounded-xl transition bg-teal-500/15 text-teal-300 border border-teal-500/30 whitespace-nowrap';
        }

        // Update table title
        document.getElementById('currentTabHeading').innerText = headings[tabId] || 'CMA DATA TABLE';
    }

    function exportCmaTableToCsv() {
        let csv = [];
        const table = document.getElementById('mainCmaTable');
        const rows = table.querySelectorAll('tr');

        for (let i = 0; i < rows.length; i++) {
            // Only export visible rows or the active tab
            if (rows[i].closest('.hidden')) continue;
            let row = [], cols = rows[i].querySelectorAll('td, th');
            for (let j = 0; j < cols.length; j++) {
                let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/(\s\s+)/gm, ' ');
                data = data.replace(/"/g, '""');
                row.push('"' + data + '"');
            }
            csv.push(row.join(','));
        }

        const csvString = csv.join('\n');
        const a = document.createElement('a');
        a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csvString);
        a.target = '_blank';
        a.download = 'ABC_Foods_CMA_Data_Report.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
</script>
@endsection
