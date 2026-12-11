@extends('layouts.app')
@section('title', 'Payment Received & Multi-Gateway Transactions')

@section('content')
<div class="space-y-6" x-data="{ showReceiptModal: false }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Payment Received & 7 Payment Gateways Ledger</h1>
            <p class="text-sm text-slate-500">Track collections & vendor payouts across Razorpay PG, BHIM UPI, NEFT/RTGS/IMPS Bank Transfer, Cash & Cheque.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('payments.online') }}" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-globe mr-1.5"></i> Online Payment Tracking
            </a>
            <button @click="showReceiptModal = true" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-plus mr-1.5"></i> Record Payment Received / Payout
            </button>
        </div>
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
                            <option value="upi_qr">UPI ID (Scan &amp; Pay)</option>
                            <option value="cashfree">Cashfree PG (UPI, Cards, NetBanking)</option>
                            <option value="payu">PayU India PG (Cards, UPI, NetBanking)</option>
                            <option value="razorpay">Razorpay PG (Cards, UPI, NetBanking)</option>
                            <option value="phonepe">PhonePe PG</option>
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

    <!-- Multi-Payment Gateway Integrations (Moved under Indian Gateways) -->
    <div id="gateways" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-lg font-bold text-slate-800 mb-1"><i class="fa-solid fa-credit-card text-emerald-600 mr-2"></i>Multi-Payment Gateway Integrations (7 Gateways — Stripe Removed)</h2>
        <p class="text-xs text-slate-500 mb-4">Configure UPI ID (Scan &amp; Pay QR), Razorpay PG, PayU India PG, PhonePe PG &amp; NEFT/RTGS/IMPS Bank Transfer.</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($supportedGateways as $gwKey => $gwLabel)
                @php $cfg = $gatewayConfigs[$gwKey] ?? null; @endphp
                <form action="{{ route('business.gateways.update') }}" method="POST" class="p-4 rounded-xl border {{ $cfg?->is_enabled ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200' }} space-y-3">
                    @csrf
                    <input type="hidden" name="gateway_name" value="{{ $gwKey }}">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-bold text-sm text-slate-900">{{ $gwLabel }}</span>
                            <span class="ml-2 px-2 py-0.5 text-[10px] rounded font-semibold uppercase {{ $cfg?->is_enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $cfg?->is_enabled ? 'Enabled' : 'Disabled' }}
                            </span>
                        </div>
                        <select name="environment" class="text-xs border rounded px-2 py-1">
                            <option value="sandbox" @selected(($cfg?->environment ?? 'sandbox') === 'sandbox')>Sandbox / UAT</option>
                            <option value="production" @selected(($cfg?->environment ?? '') === 'production')>Production Live</option>
                        </select>
                    </div>

                    @if($gwKey === 'bank_transfer')
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Account Name *</label>
                                <input type="text" name="bank_account_name" value="{{ $cfg?->bank_account_name ?: $business->bank_account_name }}" placeholder="Account Holder Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Account Number *</label>
                                <input type="text" name="bank_account_number" value="{{ $cfg?->bank_account_number ?: $business->bank_account_number }}" placeholder="Account Number" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">IFSC Code *</label>
                                <input type="text" name="bank_ifsc_code" value="{{ $cfg?->bank_ifsc_code ?: $business->bank_ifsc_code }}" placeholder="IFSC Code" class="w-full border rounded px-2.5 py-1.5 font-mono uppercase">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Branch *</label>
                                <input type="text" name="bank_branch" value="{{ $cfg?->bank_branch ?: $business->bank_branch }}" placeholder="Branch Name" class="w-full border rounded px-2.5 py-1.5">
                            </div>
                        </div>
                    @elseif($gwKey === 'upi_qr')
                        <div class="text-xs">
                            <label class="block font-bold text-slate-600 mb-1">Merchant UPI ID (VPA) *</label>
                            <input type="text" name="key_id_or_merchant_id" value="{{ $cfg?->key_id_or_merchant_id ?: $business->upi_id }}" placeholder="e.g. yourbusiness@okicici" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            <p class="text-[11px] text-slate-400 mt-1">Used for instant Scan &amp; Pay UPI QR on invoices and checkout links.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block text-slate-500 mb-1">{{ $gwKey === 'payu' ? 'PayU Merchant Key' : ($gwKey === 'cashfree' ? 'Cashfree App ID' : 'Key ID / Merchant ID / App ID') }}</label>
                                <input type="text" name="key_id_or_merchant_id" value="{{ $cfg?->key_id_or_merchant_id }}" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                            <div>
                                <label class="block text-slate-500 mb-1">{{ $gwKey === 'payu' ? 'PayU Merchant Salt' : ($gwKey === 'cashfree' ? 'Cashfree Secret Key' : 'Key Secret / Salt Key / Token') }}</label>
                                <input type="password" name="key_secret_or_salt" placeholder="••••••••••••" class="w-full border rounded px-2.5 py-1.5 font-mono">
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                        <div>
                            <label class="block text-slate-600 font-semibold mb-1">Online Gateway Commission (%)</label>
                            <input type="number" step="0.01" min="0" max="20" name="commission_percent"
                                   value="{{ $cfg?->additional_config['commission_percent'] ?? 0 }}"
                                   placeholder="e.g. 2.00" class="w-full border rounded px-2.5 py-1.5 font-mono bg-white">
                        </div>
                        <div class="flex items-end pb-1">
                            <label class="inline-flex items-center gap-1.5 text-slate-700 font-semibold cursor-pointer">
                                <input type="checkbox" name="pass_fee_to_customer" value="1" @checked($cfg?->additional_config['pass_fee_to_customer'] ?? true)>
                                <span>Add commission to customer checkout</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-4 text-xs">
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="is_enabled" value="1" @checked($cfg?->is_enabled)>
                                <span>Enable Gateway</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="is_default" value="1" @checked($cfg?->is_default)>
                                <span>Set Default</span>
                            </label>
                        </div>
                        <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg hover:bg-slate-800">
                            Update {{ $gwKey === 'upi_qr' ? 'UPI ID' : ucfirst(str_replace('_', ' ', $gwKey)) }}
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
