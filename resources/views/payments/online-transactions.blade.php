@extends('layouts.app')
@section('title', 'Online Payment Transaction Tracking — TaxKrit GST ERP')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-base">
                    <i class="fa-solid fa-globe"></i>
                </span>
                Online Payment Transaction Tracking
            </h1>
            <p class="text-sm text-slate-500 mt-1">Real-time status tracking for PayU, Razorpay, PhonePe, BHIM UPI QR, and Bank Transfer invoice payments.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('payments.index') }}" class="px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-bold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-receipt mr-1.5"></i> All Payment Vouchers
            </a>
            <a href="{{ route('payments.index') }}#gateways" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-sliders mr-1.5"></i> Gateway Settings
            </a>
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase text-slate-500">Online Collected</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fa-solid fa-circle-check"></i></span>
            </div>
            <div class="text-2xl font-black text-emerald-700 font-mono mt-2">₹{{ number_format((float) $summary['collected'], 2) }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $summary['success_count'] }} successful {{ Str::plural('txn', $summary['success_count']) }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase text-slate-500">Pending / Initiated</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs"><i class="fa-solid fa-hourglass-half"></i></span>
            </div>
            <div class="text-2xl font-black text-amber-700 font-mono mt-2">₹{{ number_format((float) $summary['pending_amount'], 2) }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $summary['pending_count'] }} awaiting confirmation</div>
        </div>

        <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase text-slate-500">Failed / Cancelled</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs"><i class="fa-solid fa-circle-xmark"></i></span>
            </div>
            <div class="text-2xl font-black text-rose-700 font-mono mt-2">{{ $summary['failed_count'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Failed gateway attempts</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase text-slate-500">Total Tracked</span>
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs"><i class="fa-solid fa-chart-line"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900 font-mono mt-2">{{ $summary['total_count'] }}</div>
            <div class="text-xs text-slate-500 mt-1">All online gateway logs</div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('payments.online') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Search Txn / Order ID / Invoice / Party</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. PAYU..., INV-001, Party name"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs focus:outline-none focus:border-indigo-600">
        </div>
        <div class="w-40">
            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Gateway</label>
            <select name="gateway" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs focus:outline-none focus:border-indigo-600">
                <option value="">All Gateways</option>
                @foreach($onlineModes as $mode)
                    <option value="{{ $mode }}" {{ request('gateway') === $mode ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $mode)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-36">
            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs focus:outline-none focus:border-indigo-600">
                <option value="">All Statuses</option>
                <option value="Success" {{ request('status') === 'Success' ? 'selected' : '' }}>Success</option>
                <option value="Pending" {{ request('status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                <option value="Failed" {{ request('status') === 'Failed' ? 'selected' : '' }}>Failed</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition">
            <i class="fa-solid fa-filter mr-1"></i> Filter
        </button>
        @if(request()->hasAny(['search', 'gateway', 'status']))
            <a href="{{ route('payments.online') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">Reset</a>
        @endif
    </form>

    {{-- Transactions Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm min-w-[820px]">
            <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Date &amp; Ref</th>
                    <th class="px-4 py-3">Party / Customer</th>
                    <th class="px-4 py-3">Invoice</th>
                    <th class="px-4 py-3">Gateway</th>
                    <th class="px-4 py-3">Order ID / Gateway Txn ID</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $txn)
                    @php
                        $statusBadge = match($txn->status) {
                            'Success' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            'Pending' => 'bg-amber-100 text-amber-700 border-amber-200',
                            'Failed'  => 'bg-rose-100 text-rose-700 border-rose-200',
                            default   => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-4 py-3">
                            <div class="font-mono font-bold text-xs text-slate-900">{{ $txn->payment_number ?: ('#TXN-' . $txn->id) }}</div>
                            <div class="text-[11px] text-slate-500">{{ $txn->payment_date?->format('d M Y, h:i A') ?? $txn->created_at?->format('d M Y, h:i A') }}</div>
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-800 text-xs">
                            {{ $txn->party?->name ?? 'Customer' }}
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if($txn->invoice)
                                <a href="{{ route('invoices.show', $txn->invoice->id) }}" class="font-mono font-bold text-indigo-700 hover:underline">
                                    {{ $txn->invoice->document_number }}
                                </a>
                            @else
                                <span class="text-slate-400">On Account</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-indigo-50 text-indigo-800 border border-indigo-200">
                                {{ str_replace('_', ' ', $txn->payment_mode) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px] text-slate-600">
                            @if($txn->gateway_order_id)
                                <div><span class="text-slate-400">ORD:</span> {{ $txn->gateway_order_id }}</div>
                            @endif
                            @if($txn->gateway_transaction_id)
                                <div class="text-slate-800 font-semibold"><span class="text-slate-400 font-normal">TXN:</span> {{ $txn->gateway_transaction_id }}</div>
                            @elseif(!$txn->gateway_order_id)
                                <span class="text-slate-400">—</span>
                            @endif
                            @if($txn->reference_notes)
                                <div class="text-[10px] text-slate-400 font-sans truncate max-w-[230px]" title="{{ $txn->reference_notes }}">{{ $txn->reference_notes }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                            ₹{{ number_format((float) $txn->amount, 2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $statusBadge }}">
                                {{ $txn->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if($txn->status === 'Success')
                                    <a href="{{ route('payments.receipt', $txn->id) }}" target="_blank"
                                       class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white rounded-lg text-[11px] font-bold transition"
                                       title="View Receipt Voucher">
                                        <i class="fa-solid fa-receipt"></i> Receipt
                                    </a>
                                @endif
                                @if($txn->invoice)
                                    <a href="{{ route('invoices.show', $txn->invoice->id) }}"
                                       class="px-2.5 py-1 bg-slate-100 hover:bg-indigo-600 text-slate-700 hover:text-white rounded-lg text-[11px] font-bold transition"
                                       title="Open Invoice">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                            <i class="fa-solid fa-globe text-3xl mb-2 text-slate-300 block"></i>
                            No online payment transactions found matching your filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($transactions->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
