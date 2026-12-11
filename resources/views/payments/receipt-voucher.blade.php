<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt Voucher — {{ $payment->payment_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
@php
    $resolveVoucherImg = function (?string $relPath, ?string $fallbackPublicPath = null): string {
        $candidates = [];
        if (!empty($relPath)) {
            if (str_starts_with($relPath, 'http://') || str_starts_with($relPath, 'https://')) {
                return $relPath;
            }
            $candidates[] = public_path('storage/' . ltrim($relPath, '/'));
            $candidates[] = storage_path('app/public/' . ltrim($relPath, '/'));
        }
        if ($fallbackPublicPath) {
            $candidates[] = $fallbackPublicPath;
        }
        foreach ($candidates as $cand) {
            if ($cand && file_exists($cand) && is_file($cand)) {
                $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'svg' => 'image/svg+xml',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    default => 'image/jpeg',
                };
                $raw = @file_get_contents($cand);
                if ($raw !== false) {
                    return 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            }
        }
        return '';
    };
    $voucherLogoSrc = $resolveVoucherImg($business->logo_path ?? null, public_path('images/taxkrit-logo.png'));
    $voucherSignSrc = $resolveVoucherImg($business->signature_path ?? null, null);
@endphp
<body class="bg-slate-100 p-6 text-slate-800 antialiased">
    <div class="max-w-2xl mx-auto bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-5 mb-6">
            <div class="flex items-start gap-3.5 min-w-0">
                @if($voucherLogoSrc !== '')
                    <img src="{{ $voucherLogoSrc }}" alt="{{ $business->business_name }} Logo" class="h-14 w-auto max-w-[110px] object-contain rounded-lg border border-slate-100 p-1 bg-white flex-shrink-0">
                @endif
                <div class="min-w-0">
                    <h1 class="text-xl font-extrabold text-slate-900 leading-tight">{{ $business->business_name }}</h1>
                    @if($business->gstin)
                        <p class="text-xs font-mono text-slate-500 mt-0.5">GSTIN: {{ $business->gstin }}</p>
                    @endif
                    <p class="text-xs text-slate-500 mt-0.5">{{ $business->address_line1 }}, {{ $business->city }}, {{ $business->state_name }} - {{ $business->pincode }}</p>
                </div>
            </div>
            <div class="text-right flex-shrink-0">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 uppercase">Receipt Voucher</span>
                <p class="text-sm font-mono font-extrabold text-slate-900 mt-2">#{{ $payment->payment_number }}</p>
                <p class="text-xs text-slate-500">Date: <strong>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</strong></p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 bg-slate-50 rounded-xl p-4 border border-slate-200 text-xs mb-6">
            <div class="space-y-1">
                <div class="text-slate-400 uppercase font-bold text-[10px]">Received From</div>
                <div class="font-bold text-slate-900 text-sm">{{ $payment->party?->name ?? 'Customer' }}</div>
                @if($payment->party?->gstin)
                    <div class="font-mono text-slate-600">GSTIN: {{ $payment->party->gstin }}</div>
                @endif
                @if($payment->party?->phone)
                    <div class="text-slate-600">Phone: {{ $payment->party->phone }}</div>
                @endif
            </div>
            <div class="space-y-1 text-right">
                <div class="text-slate-400 uppercase font-bold text-[10px]">Payment Details</div>
                <div>Mode: <strong class="uppercase">{{ str_replace('_', ' ', $payment->payment_mode) }}</strong></div>
                @if($payment->invoice)
                    <div>Against Invoice: <strong class="font-mono text-indigo-700">#{{ $payment->invoice->document_number }}</strong></div>
                @endif
                @if($payment->gateway_transaction_id)
                    <div>Ref / Txn ID: <strong class="font-mono">{{ $payment->gateway_transaction_id }}</strong></div>
                @endif
            </div>
        </div>

        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-5 flex items-center justify-between mb-6">
            <div>
                <div class="text-xs font-bold uppercase text-emerald-700">Amount Received</div>
                @if($payment->reference_notes)
                    <div class="text-xs text-slate-600 mt-1">Notes: {{ $payment->reference_notes }}</div>
                @endif
            </div>
            <div class="text-2xl font-extrabold font-mono text-emerald-900">₹{{ number_format((float) $payment->amount, 2) }}</div>
        </div>

        <div class="flex items-end justify-between pt-8 text-xs text-slate-500">
            <div>This is a system-generated Receipt Voucher.</div>
            <div class="text-right">
                <div class="font-bold text-slate-800">For {{ $business->business_name }}</div>
                @if($voucherSignSrc !== '')
                    <img src="{{ $voucherSignSrc }}" alt="Authorized Signature" class="h-12 w-auto max-w-[160px] object-contain ml-auto my-2">
                @else
                    <div class="mt-8"></div>
                @endif
                <div class="border-t border-slate-300 pt-1 uppercase font-bold text-[10px]">Authorized Signatory</div>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 no-print">
            <button onclick="window.print()" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow">
                Print / Save PDF Receipt Voucher
            </button>
        </div>
    </div>
</body>
</html>
