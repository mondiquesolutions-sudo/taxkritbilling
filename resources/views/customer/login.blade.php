<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Portal Login — TaxKrit GST ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 text-slate-800 antialiased">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        <div class="bg-gradient-to-r from-indigo-900 to-blue-700 px-6 py-6 text-white">
            <div class="text-xs font-bold uppercase tracking-wider text-indigo-200">Self-Service Client Portal</div>
            <h1 class="text-2xl font-extrabold mt-1">Customer Panel Login</h1>
            <p class="text-xs text-indigo-100 mt-1">View your invoices, download GST PDFs, pay online, and track payment receipts.</p>
        </div>

        <div class="p-6 space-y-5">
            @if(session('error'))
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('success'))
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('customer.login.submit') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Registered Email or Mobile *</label>
                    <input type="text" name="identifier" value="{{ old('identifier') }}" required placeholder="e.g. client@company.in or 98XXXXXXXX"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Invoice Number or Party Code *</label>
                    <input type="text" name="verification_code" value="{{ old('verification_code') }}" required placeholder="e.g. INV-2026-0001 or CLT-0001"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600 font-mono text-sm">
                    <p class="text-[11px] text-slate-400 mt-1">Enter any invoice number issued to you or your customer party code.</p>
                </div>

                <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow transition text-sm">
                    <i class="fa-solid fa-right-to-bracket mr-1.5"></i> Open Customer Dashboard
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="{{ route('login') }}" class="text-indigo-600 hover:underline font-bold">&larr; Business User Login</a>
                <a href="{{ route('contact.us') }}" class="text-slate-500 hover:text-indigo-600 font-semibold">Need Help?</a>
            </div>
        </div>
    </div>
</body>
</html>
