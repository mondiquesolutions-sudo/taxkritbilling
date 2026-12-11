@extends('layouts.app')
@section('title', 'Payment Received & Multi-Gateway Transactions')

@section('content')
<div class="space-y-6" x-data="{ showReceiptModal: false }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Payment Received & 7 Payment Gateways Ledger</h1>
            <p class="text-sm text-slate-500">Track collections & vendor payouts across Razorpay PG, BHIM UPI, NEFT/RTGS/IMPS Bank Transfer, Cash & Cheque.</p>
        </div>
        <button @click="showReceiptModal = true" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm">
            <i class="fa-solid fa-plus mr-1.5"></i> Record Payment Received / Payout
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                <tr>
                    <th class="px-4 py-3">Receipt No & Date</th>
                    <th class="px-4 py-3">Client / Vendor</th>
                    <th class="px-4 py-3">Invoice Linked</th>
                    <th class="px-4 py-3">Payment Gateway / Mode</th>
                    <th class="px-4 py-3">Gateway Txn / UTR</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($payments as $pay)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-mono font-bold text-slate-900">{{ $pay->payment_number }}</div>
                            <div class="text-xs text-slate-500">{{ $pay->payment_date->format('d M Y H:i') }}</div>
                        </td>
                        <td class="px-4 py-3 font-semibold">{{ $pay->party?->name }}</td>
                        <td class="px-4 py-3 font-mono text-indigo-700">{{ $pay->invoice?->document_number ?? 'On Account' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-indigo-50 text-indigo-800 border border-indigo-200">
                                {{ $pay->payment_mode }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $pay->gateway_transaction_id ?: 'Manual' }}</td>
                        <td class="px-4 py-3 text-right font-mono font-bold {{ $pay->payment_type === 'payment_received' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $pay->payment_type === 'payment_received' ? '+' : '-' }} ₹{{ number_format($pay->amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                            <i class="fa-solid fa-receipt text-2xl mb-2 text-slate-300 block"></i>
                            No payment transactions recorded yet. Click "Record Payment Received / Payout" above to record a payment.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal: Record Payment Received -->
    <div x-show="showReceiptModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold mb-4">Record Payment Received / Vendor Payout</h3>
            <form action="{{ route('payments.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Voucher Type *</label>
                        <select name="payment_type" class="w-full border rounded-lg px-3 py-2">
                            <option value="payment_received">Payment Received (Inward)</option>
                            <option value="payment_made">Vendor Payout (Outward)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Party (Client / Vendor) *</label>
                        <select name="party_id" required class="w-full border rounded-lg px-3 py-2">
                            @forelse($parties as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @empty
                                <option value="">-- No Client/Vendor Available --</option>
                            @endforelse
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Settle Against Unpaid Invoice (Optional)</label>
                    <select name="invoice_id" class="w-full border rounded-lg px-3 py-2">
                        <option value="">-- Advance / On Account --</option>
                        @foreach($unpaidInvoices as $uInv)
                            <option value="{{ $uInv->id }}">{{ $uInv->document_number }} — Due: ₹{{ number_format($uInv->balance_due, 2) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Amount (₹) *</label>
                        <input type="number" step="0.01" name="amount" required class="w-full border rounded-lg px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Payment Gateway / Mode *</label>
                        <select name="payment_mode" class="w-full border rounded-lg px-3 py-2">
                            <option value="bhim_upi">BHIM UPI (Scan & Pay)</option>
                            <option value="razorpay">Razorpay PG (Cards, UPI, NetBanking)</option>
                            <option value="bank_transfer">NEFT / RTGS / IMPS Bank Transfer</option>
                            <option value="cash">Cash Counter</option>
                            <option value="cheque">Cheque / DD</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Gateway Transaction ID / UTR Ref</label>
                    <input type="text" name="gateway_transaction_id" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" @click="showReceiptModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 text-white font-semibold rounded-lg">Save Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
