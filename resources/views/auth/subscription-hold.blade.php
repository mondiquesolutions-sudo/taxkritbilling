<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Payment Submitted - TaxKrit GST ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-900 text-slate-100 flex items-center justify-center p-4 font-sans">
    <div class="max-w-xl w-full bg-slate-800 border border-slate-700/80 rounded-3xl p-6 md:p-8 shadow-2xl space-y-6">
        
        {{-- Header & Branding --}}
        <div class="text-center space-y-3">
            <div class="inline-flex items-center justify-center p-3 bg-white/10 rounded-2xl shadow-inner">
                <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="h-14 w-14 object-contain bg-white rounded-xl p-1 shadow">
            </div>
            <div>
                <h1 class="text-2xl font-black tracking-tight text-white">Subscription Verification Required</h1>
                <p class="text-xs text-slate-400 mt-1">TaxKrit Multi-GSTIN & Enterprise Billing Platform</p>
            </div>
            
            {{-- Status Pill --}}
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-bold tracking-wide">
                <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                <span>STATUS: PAYMENT ON HOLD (UTR VERIFICATION PENDING)</span>
            </div>
        </div>

        {{-- Explanatory Note --}}
        <div class="bg-slate-900/60 border border-slate-700/60 rounded-2xl p-4 text-xs leading-relaxed text-slate-300 space-y-1.5">
            <p class="font-semibold text-white">Welcome, {{ $user->name }}!</p>
            <p>
                Your registration for <span class="text-indigo-400 font-semibold">{{ $business->business_name }}</span> has been recorded.
                Because your subscription payment was submitted via offline method (<span class="font-semibold text-amber-300">{{ strtoupper(str_replace('_', ' ', $payment->payment_mode ?? 'UPI / Bank Transfer')) }}</span>), your software license is placed <span class="text-amber-300 font-semibold">ON HOLD</span> pending credit verification by our Admin team.
            </p>
        </div>

        {{-- Order & Payment Details Grid --}}
        <div class="bg-slate-900/90 border border-slate-700/80 rounded-2xl p-4 md:p-5 space-y-3 text-xs">
            <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                <span class="text-slate-400 font-medium">Business / Company</span>
                <span class="font-bold text-white text-right">{{ $business->business_name }}</span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                <span class="text-slate-400 font-medium">GSTIN</span>
                <span class="font-mono text-slate-200">{{ $business->gstin ?: 'Unregistered (Composition/Small Biz)' }}</span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                <span class="text-slate-400 font-medium">Subscription Plan</span>
                <span class="font-bold text-indigo-300">{{ $license->plan->name ?? 'Standard Plan' }}</span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                <span class="text-slate-400 font-medium">Subscription Amount</span>
                <span class="font-extrabold text-emerald-400 text-sm">₹{{ number_format($payment->amount ?? 0, 2) }}</span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                <span class="text-slate-400 font-medium">Payment Mode</span>
                <span class="font-semibold text-slate-200">{{ strtoupper(str_replace('_', ' ', $payment->payment_mode ?? 'BHIM UPI')) }}</span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                <span class="text-slate-400 font-medium">UTR / Transaction Ref</span>
                <span class="font-mono font-bold text-amber-300 bg-amber-950/40 px-2 py-0.5 rounded border border-amber-800/50">
                    {{ $payment->gateway_transaction_id ?? 'Submitted' }}
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400 font-medium">Submission Timestamp</span>
                <span class="text-slate-300">{{ ($payment->created_at ?? now())->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        {{-- Automated WhatsApp Alert to SuperAdmin --}}
        <div class="bg-emerald-950/30 border border-emerald-600/30 rounded-2xl p-4 text-xs space-y-3">
            <div class="flex items-center gap-2 font-bold text-emerald-300">
                <i class="fa-brands fa-whatsapp text-lg"></i>
                <span>Fast-Track Activation via WhatsApp</span>
            </div>
            <p class="text-slate-300 text-[11px] leading-relaxed">
                Click below to send an automated verification message containing your business details and UTR number directly to our SuperAdmin & Support team.
            </p>
            @if(!empty($waAlertUrl))
            <a href="{{ $waAlertUrl }}" target="_blank"
               class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.99] text-white font-bold rounded-xl flex items-center justify-center gap-2 shadow-lg shadow-emerald-900/40 transition">
                <i class="fa-brands fa-whatsapp text-base"></i> Send Instant WhatsApp Alert to Admin
            </a>
            @endif
        </div>

        {{-- Actions: Refresh & Sign Out --}}
        <div class="flex flex-col sm:flex-row gap-3 pt-2">
            <button onclick="window.location.reload();"
                    class="flex-1 py-3 px-4 bg-indigo-600 hover:bg-indigo-500 active:scale-[0.99] text-white font-bold rounded-xl flex items-center justify-center gap-2 text-xs shadow-lg transition">
                <i class="fa-solid fa-rotate text-xs"></i> Check Verification Status (Refresh)
            </button>

            <form action="{{ route('logout') }}" method="POST" class="sm:w-auto">
                @csrf
                <button type="submit"
                        class="w-full sm:w-auto py-3 px-5 bg-slate-700 hover:bg-slate-600 active:scale-[0.99] text-slate-200 font-bold rounded-xl flex items-center justify-center gap-2 text-xs transition">
                    <i class="fa-solid fa-right-from-bracket text-xs"></i> Sign Out
                </button>
            </form>
        </div>

        <p class="text-[11px] text-center text-slate-400">
            Once SuperAdmin verifies the bank credit, this page will automatically grant access to your full TaxKrit ERP dashboard.
        </p>
    </div>

    {{-- Auto-check every 20 seconds --}}
    <script>
        setTimeout(function() {
            window.location.reload();
        }, 20000);
    </script>
</body>
</html>
