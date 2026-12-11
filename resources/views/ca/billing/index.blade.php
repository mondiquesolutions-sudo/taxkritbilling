@extends('ca.layout')

@section('title', 'CA Professional Fee Billing & Invoicing | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-500/10 text-amber-300 border border-amber-500/30">
                    Practice Revenue & Retainership Management
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-file-invoice-dollar text-amber-400 mr-2.5 text-lg"></i> CA Professional Fee Invoicing & Ledger
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Generate GST-compliant tax invoices for monthly retainers, tax audit fees, CMA bank loan consultations, and track outstanding receivables.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="document.getElementById('newInvoiceModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 shadow-lg shadow-amber-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Create CA Fee Invoice</span>
            </button>
        </div>
    </div>

    <!-- Stats Ribbon -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Total Billed</div>
            <div class="text-2xl font-black text-white mt-1">₹{{ number_format($invoices->sum('total_fee'), 2) }}</div>
            <div class="text-[10px] text-slate-400 mt-1">{{ $invoices->count() }} Invoices Generated</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Collected Fees</div>
            <div class="text-2xl font-black text-emerald-400 mt-1">₹{{ number_format($invoices->where('payment_status', 'paid')->sum('total_fee'), 2) }}</div>
            <div class="text-[10px] text-emerald-400 mt-1"><i class="fa-solid fa-check"></i> Bank Deposited</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Outstanding Dues</div>
            <div class="text-2xl font-black text-amber-400 mt-1">₹{{ number_format($invoices->where('payment_status', 'unpaid')->sum('total_fee'), 2) }}</div>
            <div class="text-[10px] text-amber-400 mt-1"><i class="fa-solid fa-clock"></i> Pending Collection</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Active Retainers</div>
            <div class="text-2xl font-black text-indigo-400 mt-1">{{ $clients->where('status', 'active')->count() }}</div>
            <div class="text-[10px] text-indigo-400 mt-1"><i class="fa-solid fa-repeat"></i> Monthly / Annual</div>
        </div>
    </div>

    <!-- Invoices Ledger -->
    @if($invoices->isEmpty())
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-8 text-center">
        <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-400 flex items-center justify-center mx-auto mb-3 text-xl">
            <i class="fa-solid fa-file-invoice"></i>
        </div>
        <h4 class="text-sm font-bold text-white">No Professional Fee Invoices Yet</h4>
        <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
            Issue your first tax invoice with 18% GST (SAC 9982) for Tax Audit, GST advisory, CMA preparation, or annual accounting retainership.
        </p>
        <button onclick="document.getElementById('newInvoiceModal').classList.remove('hidden')" class="mt-4 px-4 py-2 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-500 transition">
            <i class="fa-solid fa-plus mr-1"></i> Issue First Invoice
        </button>
    </div>
    @else
    <div class="bg-[#111827] border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">Invoice #</th>
                        <th class="py-3 px-4">Client Name</th>
                        <th class="py-3 px-4">Service Category</th>
                        <th class="py-3 px-4 text-right">Fee Subtotal</th>
                        <th class="py-3 px-4 text-right">GST (18%)</th>
                        <th class="py-3 px-4 text-right">Total Payable</th>
                        <th class="py-3 px-4">Date / Due</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @foreach($invoices as $inv)
                    <tr class="hover:bg-slate-800/30 transition">
                        <td class="py-3 px-4 font-mono font-bold text-white">
                            {{ $inv->invoice_number }}
                        </td>
                        <td class="py-3 px-4">
                            <div class="text-white font-semibold">{{ $inv->client ? $inv->client->client_name : 'General Client' }}</div>
                            <div class="text-[10px] text-slate-500 font-mono">{{ $inv->client && $inv->client->gstin ? $inv->client->gstin : ($inv->client ? $inv->client->pan : '') }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                {{ $inv->service_category }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-slate-300">
                            ₹{{ number_format($inv->subtotal, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-slate-400">
                            ₹{{ number_format($inv->cgst + $inv->sgst + $inv->igst, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-emerald-400">
                            ₹{{ number_format($inv->total_fee, 2) }}
                        </td>
                        <td class="py-3 px-4 text-[11px]">
                            <div class="text-slate-300">{{ date('d M Y', strtotime($inv->invoice_date)) }}</div>
                            @if($inv->due_date)
                                <div class="text-slate-500">Due: {{ date('d M Y', strtotime($inv->due_date)) }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($inv->payment_status === 'paid')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                    <i class="fa-solid fa-check mr-1"></i> Paid
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                    <i class="fa-solid fa-clock mr-1"></i> Unpaid
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <button onclick="window.print()" class="px-2.5 py-1 text-slate-400 hover:text-white bg-slate-800 hover:bg-slate-700 rounded-lg transition">
                                <i class="fa-solid fa-print"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>

<!-- Modal: Create CA Fee Invoice -->
<div id="newInvoiceModal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#111827] border border-slate-800 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="text-base font-bold text-white flex items-center">
                <i class="fa-solid fa-file-invoice-dollar text-amber-400 mr-2"></i> Issue CA Fee Tax Invoice (SAC 9982)
            </h3>
            <button onclick="document.getElementById('newInvoiceModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('ca.billing.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Select Client *</label>
                <select name="ca_client_id" required class="w-full bg-[#0b0f19] border border-slate-700 focus:border-amber-500 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="">-- Choose Assessee / Client --</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->client_name }} ({{ $c->pan ?: 'No PAN' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Service Category *</label>
                    <select name="service_category" required class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="Monthly GST Retainer">Monthly GST Retainer</option>
                        <option value="Section 44AB Tax Audit">Section 44AB Tax Audit</option>
                        <option value="CMA Bank Loan Preparation">CMA Bank Loan Preparation</option>
                        <option value="Income Tax Return Filing">Income Tax Return Filing</option>
                        <option value="Statutory Company Audit">Statutory Company Audit</option>
                        <option value="TDS Compliance & Returns">TDS Compliance & Returns</option>
                        <option value="ROC / MCA Annual Filing">ROC / MCA Annual Filing</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">GST Rate</label>
                    <select name="gst_rate" id="modalGstRate" onchange="calcInvoiceModal()" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="18">18% GST (9% CGST + 9% SGST)</option>
                        <option value="0">0% (Exempt / Below Threshold)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Professional Fee Subtotal (₹) *</label>
                <input type="number" step="0.01" name="subtotal" id="modalSubtotal" value="15000" oninput="calcInvoiceModal()" required placeholder="e.g. 25000" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-amber-500 rounded-xl px-3 py-2 text-xs text-white font-mono">
            </div>

            <!-- Tax Breakdown Card -->
            <div class="bg-[#0b0f19] border border-slate-800 rounded-xl p-3 text-xs space-y-1">
                <div class="flex justify-between text-slate-400">
                    <span>Tax (GST):</span>
                    <span id="modalTaxAmount" class="font-mono text-white">₹2,700.00</span>
                </div>
                <div class="flex justify-between font-bold text-white pt-1 border-t border-slate-800">
                    <span>Total Invoice Amount:</span>
                    <span id="modalTotalAmount" class="font-mono text-emerald-400">₹17,700.00</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Invoice Date *</label>
                    <input type="date" name="invoice_date" value="{{ date('Y-m-d') }}" required class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Due Date</label>
                    <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+15 days')) }}" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Invoice Notes / Bank Details</label>
                <textarea name="notes" rows="2" placeholder="Bank: HDFC Bank, A/c: 502000..., IFSC: HDFC0001234" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white"></textarea>
            </div>

            <div class="flex items-center justify-end space-x-3 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('newInvoiceModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs text-slate-400 hover:text-white bg-slate-800 transition">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 transition">
                    Generate Invoice
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function calcInvoiceModal() {
    const subtotal = parseFloat(document.getElementById('modalSubtotal').value) || 0;
    const gstRate = parseFloat(document.getElementById('modalGstRate').value) || 0;
    const tax = (subtotal * gstRate) / 100;
    const total = subtotal + tax;

    document.getElementById('modalTaxAmount').innerText = '₹' + tax.toFixed(2);
    document.getElementById('modalTotalAmount').innerText = '₹' + total.toFixed(2);
}
</script>
@endsection
