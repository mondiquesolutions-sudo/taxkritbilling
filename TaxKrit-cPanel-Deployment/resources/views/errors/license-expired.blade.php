<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Software License Required - TaxKrit ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-6 text-white">
    <div class="max-w-lg w-full bg-slate-800 border border-slate-700 rounded-2xl p-8 text-center space-y-4 shadow-2xl">
        <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="h-16 w-16 mx-auto object-contain bg-white rounded-2xl p-1 shadow-lg mb-2">
        <h1 class="text-xl font-bold">TaxKrit Software License Verification</h1>
        <p class="text-sm text-slate-300">{{ $message ?? 'Your business license key has expired or been suspended.' }}</p>
        <div class="p-4 rounded-xl bg-slate-900/70 text-xs text-slate-400 font-mono">
            Please contact your SuperAdmin to renew or activate your TaxKrit License Key.
        </div>
    </div>
</body>
</html>
