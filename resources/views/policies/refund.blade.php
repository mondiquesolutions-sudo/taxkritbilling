<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refund &amp; Cancellation Policy — TaxKrit GST ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
@php
    $policies = \App\Http\Controllers\SuperAdmin\SuperAdminLicenseController::getLegalPolicies();
    $policyBody = $policies['refund'] ?? '';
    $isHtml = $policyBody !== strip_tags($policyBody);
@endphp
<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="max-w-4xl mx-auto px-4 py-10">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Legal &amp; Compliance</span>
                    <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Refund &amp; Cancellation Policy</h1>
                    <p class="text-xs text-slate-500 mt-1">Last Updated: {{ $policies['last_updated'] ?? date('F d, Y') }} &bull; TaxKrit GST ERP (Mondique Solutions (OPC) Private Limited)</p>
                </div>
                <a href="{{ url('/') }}" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl hover:bg-slate-800">Back to Home</a>
            </div>

            <div class="space-y-4 text-sm leading-relaxed text-slate-700">
                @if($isHtml)
                    {!! $policyBody !!}
                @else
                    {!! nl2br(e($policyBody)) !!}
                @endif
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-wrap gap-4 text-xs font-semibold text-indigo-600">
                <a href="{{ route('policy.privacy') }}" class="hover:underline">Privacy Policy</a>
                <a href="{{ route('policy.terms') }}" class="hover:underline">Terms &amp; Conditions</a>
            </div>
        </div>
    </div>
</body>
</html>
