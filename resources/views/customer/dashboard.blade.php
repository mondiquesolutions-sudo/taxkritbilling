<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard — {{ $party->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 antialiased" x-data="{ tab: 'invoices' }">
    <header class="bg-slate-900 text-white px-4 sm:px-8 py-4 shadow">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-[11px] uppercase tracking-wider text-indigo-300 font-bold">Customer Self-Service Portal</div>
                <h1 class="text-lg sm:text-xl font-extrabold">{{ $party->name }}</h1>
                <p class="text-xs text-slate-300">
                    Seller: <strong>{{ $business?->business_name }}</strong>
                    @if($party->gstin) &bull; Your GSTIN: <span class="font-mono">{{ $party->gstin }}</span> @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-mono bg-white/10 px-3 py-1.5 rounded-lg">{{ $party->party_code }}</span>
                <form action="{{ route('customer.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg transition">
                        <i class="fa-solid fa-right-from-bracket mr-1"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-8 py-6 space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-bold uppercase text-slate-400">Total Billed</div>
                <div class="text-2xl font-black text-slate-900 font-mono mt-1">₹{{ number_format((float) $summary['total_billed'], 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $summary['invoice_count'] }} total documents</div>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm">
                <div class="text-xs font-bold uppercase text-emerald-600">Total Paid</div>
                <div class="text-2xl font-black text-emerald-700 font-mono mt-1">₹{{ number_format((float) $summary['total_paid'], 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $payments->where('status', 'Success')->count() }} confirmed receipts</div>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-sm">
                <div class="text-xs font-bold uppercase text-rose-600">Pending Balance Due</div>
                <div class="text-2xl font-black text-rose-700 font-mono mt-1">₹{{ number_format((float) $summary['balance_due'], 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $summary['pending_count'] }} unpaid {{ Str::plural('invoice', $summary['pending_count']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-indigo-200 p-4 shadow-sm">
                <div class="text-xs font-bold uppercase text-indigo-600">Seller Support</div>
                <div class="text-xs font-bold text-slate-800 mt-2 truncate">{{ $business?->phone ?: '—' }}</div>
                <div class="text-[11px] text-slate-500 truncate">{{ $business?->email ?: '—' }}</div>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2">
            <button @click="tab = 'invoices'" :class="tab === 'invoices' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                <i class="fa-solid fa-file-invoice-dollar mr-1.5"></i> My Invoices &amp; Pay Online ({{ $invoices->count() }})
            </button>
            <button @click="tab = 'payments'" :class="tab === 'payments' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                <i class="fa-solid fa-receipt mr-1.5"></i> Payment Receipts ({{ $payments->count() }})
            </button>
        </div>

        {{-- Tab 1: Invoices --}}
        <div x-show="tab === 'invoices'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm min-w-[700px]">
                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Document No &amp; Date</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Balance Due</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-mono font-bold text-indigo-700">{{ $inv->document_number }}</div>
                                <div class="text-[11px] text-slate-500">{{ $inv->document_date?->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $inv->document_type_label }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold">₹{{ number_format((float) $inv->grand_total, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold {{ $inv->balance_due > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                ₹{{ number_format((float) $inv->balance_due, 2) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $inv->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($inv->payment_status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ $inv->payment_status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ $inv->getPublicPdfUrl() }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                                    <i class="fa-solid fa-file-pdf text-rose-600"></i> PDF
                                </a>
                                @if((float) $inv->balance_due > 0 && in_array($inv->document_type, ['sales_invoice', 'proforma_invoice', 'quotation'], true))
                                    <a href="{{ $inv->getPublicPaymentUrl() }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                                        <i class="fa-solid fa-bolt"></i> Pay Online
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-10 text-center text-slate-400">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tab 2: Payments --}}
        <div x-show="tab === 'payments'" x-cloak class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm min-w-[700px]">
                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Receipt No &amp; Date</th>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Mode</th>
                        <th class="px-4 py-3">Transaction ID</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Receipt</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $pay)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-mono font-bold text-slate-900">{{ $pay->payment_number ?: ('#TXN-' . $pay->id) }}</div>
                                <div class="text-[11px] text-slate-500">{{ $pay->payment_date?->format('d M Y, h:i A') }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-indigo-700">{{ $pay->invoice?->document_number ?? 'On Account' }}</td>
                            <td class="px-4 py-3 uppercase text-xs font-semibold">{{ str_replace('_', ' ', $pay->payment_mode) }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $pay->gateway_transaction_id ?: ($pay->gateway_order_id ?: 'Manual') }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">₹{{ number_format((float) $pay->amount, 2) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $pay->status === 'Success' ? 'bg-emerald-100 text-emerald-700' : ($pay->status === 'Pending' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ $pay->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if($pay->status === 'Success')
                                    <a href="{{ route('customer.receipt.public', $pay->id) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white text-xs font-bold transition">
                                        <i class="fa-solid fa-print"></i> Receipt
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-10 text-center text-slate-400">No payment receipts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
