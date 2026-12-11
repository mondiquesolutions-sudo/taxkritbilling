<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Software License Verification - TaxKrit ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-6 text-white font-sans">
    <div class="max-w-lg w-full bg-slate-800 border border-slate-700 rounded-2xl p-8 text-center space-y-6 shadow-2xl">
        <div class="inline-block p-3 bg-white/10 rounded-2xl">
            <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="h-14 w-14 mx-auto object-contain bg-white rounded-xl p-1 shadow">
        </div>
        
        <div class="space-y-2">
            <h1 class="text-xl font-bold tracking-tight text-white">License Verification Required</h1>
            <p class="text-sm text-slate-300 leading-relaxed">{{ $message ?? 'Your business software license is currently on hold or inactive.' }}</p>
        </div>

        <div class="p-4 rounded-xl bg-slate-900/80 border border-slate-700/60 text-xs text-slate-400 space-y-1">
            <p class="font-semibold text-slate-300">Need Immediate Help?</p>
            <p>Please contact SuperAdmin & Support to activate or renew your TaxKrit license key.</p>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 justify-center items-center pt-2">
            <a href="https://wa.me/919820000001?text=Hello%20TaxKrit%20Support,%20I%20need%20help%20with%20my%20software%20license%20activation." target="_blank"
               class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-lg transition">
                <i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp Support
            </a>

            <form action="{{ route('logout') }}" method="POST" class="w-full sm:w-auto">
                @csrf
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-slate-700 hover:bg-slate-600 text-slate-200 text-xs font-bold flex items-center justify-center gap-2 transition">
                    <i class="fa-solid fa-right-from-bracket text-xs"></i> Sign Out
                </button>
            </form>
        </div>
    </div>
</body>
</html>
