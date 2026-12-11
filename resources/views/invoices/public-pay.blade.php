<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Invoice {{ $invoice->document_number }} — {{ $business->business_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 text-slate-800 antialiased">
    <div class="max-w-xl mx-auto bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden" x-data="{
        loading: false,
        session: null,
        error: '',
        txnId: '',
        async pay(gateway) {
            this.loading = true;
            this.error = '';
            this.session = null;
            try {
                const res = await fetch(@js(route('invoices.public-pay.initiate', $invoice->id)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ gateway, token: @js($token) })
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'success') {
                    this.error = data.message || 'Unable to start payment.';
                    return;
                }
                this.session = data.gateway_session;
                if (gateway === 'razorpay' && window.Razorpay && this.session.key_id) {
                    const rzp = new window.Razorpay({
                        key: this.session.key_id,
                        amount: this.session.amount_paise,
                        currency: this.session.currency || 'INR',
                        name: @js($business->business_name),
                        description: 'Invoice {{ $invoice->document_number }}',
                        handler: (resp) => {
                            this.submitConfirm('razorpay', this.session.gateway_order_id, resp.razorpay_payment_id, resp.razorpay_signature || '');
                        }
                    });
                    rzp.open();
                } else if (gateway === 'payu' && this.session.action_url) {
                    const pf = document.createElement('form');
                    pf.method = 'POST';
                    pf.action = this.session.action_url;
                    const fields = ['key', 'txnid', 'amount', 'productinfo', 'firstname', 'email', 'phone', 'surl', 'furl', 'hash'];
                    for (const k of fields) {
                        const inp = document.createElement('input');
                        inp.type = 'hidden'; inp.name = k; inp.value = this.session[k] ?? '';
                        pf.appendChild(inp);
                    }
                    document.body.appendChild(pf);
                    pf.submit();
                } else if (gateway === 'cashfree') {
                    if (this.session.payment_session_id && window.Cashfree) {
                        const cf = window.Cashfree({ mode: this.session.environment === 'production' ? 'production' : 'sandbox' });
                        cf.checkout({
                            paymentSessionId: this.session.payment_session_id,
                            redirectTarget: '_self'
                        });
                    } else {
                        this.error = this.session.api_error || 'Cashfree session could not be initialized.';
                    }
                }
            } catch (e) {
                this.error = 'Network error. Please try again.';
            } finally {
                this.loading = false;
            }
        },
        submitConfirm(mode, orderId, txn, sig) {
            const f = document.createElement('form');
            f.method = 'POST';
            f.action = @js(route('invoices.public-pay.confirm', $invoice->id));
            const data = {
                _token: @js(csrf_token()),
                token: @js($token),
                payment_mode: mode,
                gateway_order_id: orderId || '',
                gateway_transaction_id: txn || ('TXN-' + Date.now()),
                gateway_signature: sig || ''
            };
            for (const [k, v] of Object.entries(data)) {
                const i = document.createElement('input');
                i.type = 'hidden'; i.name = k; i.value = v;
                f.appendChild(i);
            }
            document.body.appendChild(f);
            f.submit();
        }
    }">
        <div class="bg-gradient-to-r from-indigo-900 to-blue-700 text-white p-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-xs uppercase tracking-wider text-indigo-200 font-bold">Online Invoice Payment</div>
                <h1 class="text-xl font-extrabold mt-1">{{ $business->business_name }}</h1>
                <p class="text-xs text-indigo-100 mt-0.5">Invoice #{{ $invoice->document_number }} &bull; Date: {{ \Carbon\Carbon::parse($invoice->document_date)->format('d M Y') }}</p>
            </div>
            <a href="{{ $invoice->getPublicPdfUrl() }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 text-white text-xs font-bold">
                Download PDF
            </a>
        </div>

        <div class="p-6 space-y-5">
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-sm space-y-2">
                <div class="flex justify-between"><span class="text-slate-500">Billed To:</span><strong>{{ $invoice->party?->name ?? 'Customer' }}</strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Invoice Total:</span><span class="font-mono font-bold">₹{{ number_format((float) $invoice->grand_total, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Already Paid:</span><span class="font-mono text-emerald-700">₹{{ number_format((float) $invoice->paid_amount, 2) }}</span></div>
                <div class="flex justify-between pt-2 border-t border-slate-200 text-base">
                    <span class="font-bold text-slate-800">Balance Due:</span>
                    <span class="font-mono font-extrabold text-indigo-700">₹{{ number_format((float) $invoice->balance_due, 2) }}</span>
                </div>
            </div>

            @if((float) $invoice->balance_due <= 0)
                <div class="p-5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
                    <div class="text-emerald-700 font-extrabold text-lg">PAID IN FULL</div>
                    <p class="text-xs text-emerald-600 mt-1">Thank you for your payment!</p>
                </div>
            @else
                <div class="space-y-3">
                    <div class="text-xs font-bold uppercase text-slate-500">Choose Payment Method</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @php
                            $gwMap = collect($enabledGateways ?? [])->keyBy('gateway_name');
                            $pgList = $gwMap->keys()->filter(fn($g) => in_array($g, ['payu', 'cashfree', 'razorpay', 'phonepe']))->values();
                            if ($pgList->isEmpty()) $pgList = collect(['payu', 'cashfree', 'razorpay', 'phonepe']);
                        @endphp
                        @foreach($pgList as $pg)
                            @php
                                $cfg = $gwMap->get($pg);
                                $commPct = (float) ($cfg?->additional_config['commission_percent'] ?? 0);
                                $passFee = (bool) ($cfg?->additional_config['pass_fee_to_customer'] ?? ($commPct > 0));
                                $baseAmt = (float) $invoice->balance_due;
                                $commAmt = ($passFee && $commPct > 0) ? round($baseAmt * ($commPct / 100), 2) : 0;
                                $totalPay = round($baseAmt + $commAmt, 2);
                                $btnCls = $pg === 'razorpay'
                                    ? 'bg-blue-600 hover:bg-blue-700'
                                    : ($pg === 'payu'
                                        ? 'bg-emerald-600 hover:bg-emerald-700'
                                        : ($pg === 'cashfree' ? 'bg-teal-600 hover:bg-teal-700' : 'bg-purple-600 hover:bg-purple-700'));
                            @endphp
                            <button type="button" @click="pay('{{ $pg }}')" :disabled="loading"
                                    class="py-3 px-4 rounded-xl text-white font-bold text-sm shadow-sm {{ $btnCls }}">
                                <div>Pay ₹{{ number_format($totalPay, 2) }} via {{ strtoupper($pg) }}</div>
                                @if($commAmt > 0)
                                    <div class="text-[10px] font-normal opacity-90">(Includes {{ number_format($commPct, 2) }}% Gateway Fee: ₹{{ number_format($commAmt, 2) }})</div>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    @if(!empty($business->upi_id))
                        @php
                            $cleanPa = preg_replace('/\s+/', '', trim($business->upi_id));
                            $cleanPn = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 ]/', '', $business->business_name))) ?: 'Merchant';
                            $cleanTn = preg_replace('/[^A-Za-z0-9\-]/', '', $invoice->document_number);
                            $upiUri = 'upi://pay?pa=' . $cleanPa . '&pn=' . rawurlencode($cleanPn) . '&am=' . number_format((float) $invoice->balance_due, 2, '.', '') . '&cu=INR&tn=' . rawurlencode($cleanTn);
                        @endphp
                        <a href="{{ $upiUri }}" class="block text-center py-2.5 px-4 rounded-xl border border-indigo-300 bg-indigo-50 text-indigo-800 font-bold text-sm hover:bg-indigo-100">
                            Pay via UPI App ({{ $business->upi_id }})
                        </a>
                    @endif
                </div>

                <div x-show="error" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold" x-text="error"></div>

                <div x-show="session" x-cloak class="p-4 rounded-xl bg-indigo-50 border border-indigo-200 text-xs space-y-2">
                    <div class="font-bold text-indigo-900">Order Ref: <span class="font-mono" x-text="session?.gateway_order_id"></span></div>
                    <div class="flex gap-2">
                        <input type="text" x-model="txnId" placeholder="Enter Payment / UTR Txn ID" class="flex-1 border rounded-lg px-3 py-1.5 bg-white font-mono">
                        <button type="button" @click="submitConfirm(session.gateway, session.gateway_order_id, txnId, '')"
                                class="px-4 py-1.5 bg-emerald-600 text-white font-bold rounded-lg">
                            Submit
                        </button>
                    </div>
                </div>
            @endif
        </div>
        <div class="bg-slate-50 border-t border-slate-200 px-6 py-3 flex flex-wrap items-center justify-center gap-4 text-[11px] text-slate-500">
            <a href="{{ route('policy.refund') }}" target="_blank" class="hover:text-indigo-600 font-semibold">Refund Policy</a>
            <span>&bull;</span>
            <a href="{{ route('policy.privacy') }}" target="_blank" class="hover:text-indigo-600 font-semibold">Privacy Policy</a>
            <span>&bull;</span>
            <a href="{{ route('policy.terms') }}" target="_blank" class="hover:text-indigo-600 font-semibold">Terms &amp; Conditions</a>
        </div>
    </div>
</body>
</html>
