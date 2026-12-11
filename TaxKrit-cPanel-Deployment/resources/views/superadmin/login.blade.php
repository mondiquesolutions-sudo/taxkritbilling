<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaxKrit SuperAdmin Portal Login - SaaS Control Center</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl space-y-6">
        <div class="text-center space-y-3">
            <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="h-20 w-20 mx-auto object-contain bg-white rounded-2xl p-1 shadow-xl">
            <div>
                <h1 class="text-2xl font-black text-white">TaxKrit SuperAdmin Portal</h1>
                <p class="text-xs text-slate-400 mt-1">
                    Strictly isolated Master License & Multi-Tenant Management Portal.<br>
                    <span class="text-emerald-400 font-semibold">Simplify Tax. Empower Tomorrow.</span>
                </p>
            </div>
        </div>

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('superadmin.login.submit') }}" method="POST" class="space-y-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-slate-400 mb-1">SuperAdmin Master Email *</label>
                <input type="email" name="email" value="{{ old('email', 'care.mondique@gmail.com') }}" required
                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-400 mb-1">Master Password *</label>
                <input type="password" name="password" value="Adminsuper@123" required
                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-amber-500">
            </div>

            <button type="submit" class="w-full py-3 bg-amber-500 hover:bg-amber-400 text-slate-950 font-black rounded-xl shadow-lg transition">
                <i class="fa-solid fa-shield-halved mr-1.5"></i> Authenticate into SuperAdmin Portal
            </button>
        </form>
    </div>

</body>
</html>
