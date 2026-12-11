@extends('ca.layout')

@section('title', 'AI Document Analyser Studio | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-teal-500/10 text-teal-300 border border-teal-500/30">
                    Dual Engine: Rule Parser + LLM
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-wand-magic-sparkles text-teal-400 mr-2.5 text-lg"></i> AI Document Analyser & Audit Studio
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Instant extraction & arithmetic verification for Invoices, Purchase Bills, Form 26AS, and Bank Statements.
            </p>
        </div>

        <a href="{{ route('ca.settings') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition flex items-center space-x-1.5 self-start sm:self-auto">
            <i class="fa-solid fa-key text-teal-400 text-xs"></i>
            <span>Configure AI API Key</span>
        </a>
    </div>

    <!-- Main Studio Box -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-60 h-60 bg-teal-500/5 rounded-full blur-3xl pointer-events-none"></div>

        <form action="{{ route('ca.analyser.upload') }}" method="POST" enctype="multipart/form-data" id="analyserForm" class="space-y-6">
            @csrf

            <!-- Options Row -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Document Type *</label>
                    <select name="document_type" id="doc_type" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2.5 text-xs text-white">
                        <option value="tax_invoice">Tax Invoice (Sales / Outward)</option>
                        <option value="purchase_bill">Purchase Bill (Inward / Vendor)</option>
                        <option value="bank_statement">Bank Account Statement</option>
                        <option value="form_26as">Form 26AS / AIS / TIS</option>
                        <option value="balance_sheet">Balance Sheet & P&L Scan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Link to Client (Optional)</label>
                    <select name="ca_client_id" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2.5 text-xs text-slate-200">
                        <option value="">— General CA Practice (No Client) —</option>
                        @foreach($clients as $cl)
                            <option value="{{ $cl->id }}" {{ request('client_id') == $cl->id ? 'selected' : '' }}>
                                {{ $cl->client_name }} ({{ $cl->gstin ?: $cl->pan_number ?: 'General' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Deep AI Analysis</label>
                    <div class="flex items-center h-[38px] px-3.5 bg-[#0b0f19] border border-slate-700 rounded-xl">
                        <label class="flex items-center text-xs text-slate-300 cursor-pointer w-full">
                            <input type="checkbox" name="use_gemini" value="1" checked class="w-4 h-4 rounded bg-[#111827] border-slate-700 text-teal-500 focus:ring-teal-500">
                            <span class="ml-2 font-medium">Enable Gemini AI if configured</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Upload Tabs: File Upload vs Direct Text Paste -->
            <div>
                <div class="flex items-center space-x-2 border-b border-slate-800 pb-2 mb-4">
                    <button type="button" onclick="switchInputMode('file')" id="tab-file" class="px-3 py-1.5 rounded-lg text-xs font-bold transition bg-teal-500/10 text-teal-400 border border-teal-500/30">
                        <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i> File Upload (PDF / Image / TXT / CSV)
                    </button>
                    <button type="button" onclick="switchInputMode('text')" id="tab-text" class="px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-400 hover:text-white">
                        <i class="fa-solid fa-keyboard mr-1.5"></i> Direct Text / OCR Input
                    </button>
                </div>

                <!-- 1. File Upload Dropzone -->
                <div id="fileUploadContainer">
                    <div class="border-2 border-dashed border-slate-700 hover:border-teal-500/60 bg-[#0b0f19]/60 rounded-2xl p-8 text-center transition cursor-pointer"
                         onclick="document.getElementById('fileInput').click()"
                         ondragover="event.preventDefault(); this.classList.add('border-teal-500');"
                         ondragleave="this.classList.remove('border-teal-500');"
                         ondrop="handleFileDrop(event)">
                        
                        <input type="file" id="fileInput" name="document_file" class="hidden" onchange="previewSelectedFile(this)"
                               accept=".pdf,.png,.jpg,.jpeg,.txt,.csv,.json">

                        <div class="w-14 h-14 mx-auto rounded-2xl bg-teal-500/10 text-teal-400 flex items-center justify-center text-2xl mb-3">
                            <i class="fa-solid fa-file-arrow-up"></i>
                        </div>
                        <h4 class="text-sm font-bold text-white" id="uploadLabel">Drag & drop your document here, or <span class="text-teal-400 underline">browse</span></h4>
                        <p class="text-[11px] text-slate-400 mt-1">Supports Tax Invoices (PDF/Image), Bank Statements (CSV/TXT), Form 26AS. Max 10MB.</p>
                        <div id="fileSelectedBadge" class="hidden mt-3 inline-flex items-center px-3 py-1 rounded-full text-xs font-mono bg-teal-500/20 text-teal-300 border border-teal-500/40"></div>
                    </div>
                </div>

                <!-- 2. Direct Text Paste Area -->
                <div id="textUploadContainer" class="hidden space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-400">Paste Invoice or Statement Text:</label>
                        <!-- Quick Sample Presets -->
                        <div class="flex items-center space-x-1.5 text-[11px]">
                            <span class="text-slate-500">Quick Test Samples:</span>
                            <button type="button" onclick="loadSample('b2b_clean')" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-teal-400 font-mono transition">B2B Clean</button>
                            <button type="button" onclick="loadSample('b2b_mismatch')" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-rose-400 font-mono transition">Math Mismatch</button>
                            <button type="button" onclick="loadSample('bank_stmt')" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-blue-400 font-mono transition">Bank Stmt</button>
                        </div>
                    </div>
                    <textarea name="document_text" id="document_text" rows="8" placeholder="Paste invoice text, extracted OCR strings, or bank statement lines here..."
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl p-4 text-xs font-mono text-slate-200 placeholder-slate-600 leading-relaxed"></textarea>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="pt-4 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-[11px] text-slate-400 flex items-center">
                    <i class="fa-solid fa-shield-halved text-teal-400 mr-2 text-sm"></i>
                    <span>Secure Local Rule Verification &bull; Checks GSTIN validity, math sum & place of supply</span>
                </div>

                <button type="submit" id="btnSubmitScan" class="w-full sm:w-auto px-8 py-3 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 shadow-xl shadow-teal-500/20 transition flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-bolt text-xs"></i>
                    <span>Execute AI Document Audit</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Recent Scans Stream -->
    @if($recentDocs->isNotEmpty())
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
            <h3 class="text-sm font-bold text-white mb-4 flex items-center">
                <i class="fa-solid fa-clock-rotate-left text-teal-400 mr-2"></i> Recently Analyzed Documents
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($recentDocs as $d)
                    @php $ext = $d->extracted_data ?? []; @endphp
                    <a href="{{ route('ca.analyser.show', $d->id) }}" class="p-3.5 rounded-xl bg-slate-800/30 hover:bg-slate-800/70 border border-slate-800 transition flex items-center justify-between">
                        <div class="flex items-center space-x-3 truncate">
                            <div class="w-9 h-9 rounded-lg bg-slate-800 text-teal-400 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-file-invoice text-sm"></i>
                            </div>
                            <div class="truncate">
                                <div class="text-xs font-bold text-white truncate">{{ $d->document_name }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    Inv: <span class="font-mono text-slate-300">{{ $ext['invoice_no'] ?? 'N/A' }}</span> &bull;
                                    Total: <strong class="text-emerald-400">₹{{ number_format($ext['total_amount'] ?? 0, 2) }}</strong>
                                </div>
                            </div>
                        </div>

                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border shrink-0 ml-2 {{ $d->risk_badge_class }}">
                            {{ $d->risk_level }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>

<script>
    function switchInputMode(mode) {
        const fileTab = document.getElementById('tab-file');
        const textTab = document.getElementById('tab-text');
        const fileBox = document.getElementById('fileUploadContainer');
        const textBox = document.getElementById('textUploadContainer');

        if (mode === 'file') {
            fileTab.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-teal-500/10 text-teal-400 border border-teal-500/30';
            textTab.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-400 hover:text-white';
            fileBox.classList.remove('hidden');
            textBox.classList.add('hidden');
        } else {
            textTab.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-teal-500/10 text-teal-400 border border-teal-500/30';
            fileTab.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-400 hover:text-white';
            textBox.classList.remove('hidden');
            fileBox.classList.add('hidden');
        }
    }

    function previewSelectedFile(input) {
        if (input.files && input.files[0]) {
            const f = input.files[0];
            const badge = document.getElementById('fileSelectedBadge');
            badge.innerText = 'Selected: ' + f.name + ' (' + (f.size / 1024).toFixed(1) + ' KB)';
            badge.classList.remove('hidden');
            document.getElementById('uploadLabel').innerText = 'File ready for audit:';
        }
    }

    function handleFileDrop(e) {
        e.preventDefault();
        e.currentTarget.classList.remove('border-teal-500');
        if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            document.getElementById('fileInput').files = e.dataTransfer.files;
            previewSelectedFile(document.getElementById('fileInput'));
        }
    }

    function loadSample(type) {
        switchInputMode('text');
        const docText = document.getElementById('document_text');
        const docType = document.getElementById('doc_type');

        if (type === 'b2b_clean') {
            docType.value = 'tax_invoice';
            docText.value = `TAX INVOICE
Supplier: Reliance Digital Retail Ltd
GSTIN: 27AABCR1234F1Z5
State: Maharashtra (27)
Invoice No: INV-2026/08942
Date: 15/11/2026

Billed To: Apex Global Technologies Pvt Ltd
GSTIN: 27AABCA1234F1Z5
State: Maharashtra (27)

Item Description: Dell Precision 7680 Workstation
HSN Code: 8471
Quantity: 2 Nos
Rate: 50,000.00
Taxable Value: 1,00,000.00
CGST @ 9%: 9,000.00
SGST @ 9%: 9,000.00
IGST: 0.00
Grand Total: 1,18,000.00`;
        } else if (type === 'b2b_mismatch') {
            docType.value = 'tax_invoice';
            docText.value = `TAX INVOICE - VENDOR BILL
Supplier: Quick Tech Solutions
GSTIN: 24AAACQ4321B1Z9
State: Gujarat (24)
Invoice No: VEND-9921
Date: 18/11/2026

Customer: Mondique Enterprise
GSTIN: 27AAACM9999K1Z4
State: Maharashtra (27)

Taxable Amount: 50,000.00
CGST: 4,500.00
SGST: 4,500.00
IGST: 0.00
Total Amount: 65,000.00`;
        } else if (type === 'bank_stmt') {
            docType.value = 'bank_statement';
            docText.value = `HDFC BANK CURRENT ACCOUNT STATEMENT
Account No: 50200012345678
Branch: Fort, Mumbai
Period: 01/11/2026 to 20/11/2026

02/11/2026  NEFT-CLIENT-INV-441-PAYMENT         150,000.00  CR
05/11/2026  CHQ-77821-VENDOR-RAW-MATERIAL        65,000.00  DR
10/11/2026  CASH DEPOSIT-BRANCH COUNTER         250,000.00  CR
15/11/2026  GST PAYMENT CHALLAN 281-PMT-06       18,000.00  DR
20/11/2026  UPI-OFFICE-EXPENSES-SUPPLIES          4,500.00  DR`;
        }
    }
</script>
@endsection
