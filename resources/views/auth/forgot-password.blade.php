<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - TaxKrit Enterprise ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl space-y-6">
        <!-- Logo and Header -->
        <div class="text-center space-y-3">
            <a href="{{ route('login') }}" class="inline-block transition hover:opacity-90">
                <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="h-16 w-16 mx-auto object-contain bg-white rounded-2xl p-1 shadow-xl">
            </a>
            <div>
                <h1 class="text-2xl font-black text-white">Reset Account Password</h1>
                <p class="text-xs text-slate-400 mt-1">
                    Enter your registered email address and we will generate a secure reset link.
                </p>
            </div>
        </div>

        <!-- Session Status / Alert -->
        @if(session('status'))
            <div class="p-4 rounded-2xl bg-emerald-950/60 border border-emerald-500/40 text-emerald-200 text-xs space-y-2">
                <div class="flex items-center gap-2 font-bold text-emerald-300">
                    <i class="fa-solid fa-circle-check text-base"></i>
                    <span>{{ session('status') }}</span>
                </div>
                <p class="text-[11px] text-slate-300">
                    A password reset link has been dispatched to <span class="font-mono text-emerald-300 font-bold">{{ session('email') }}</span>.
                </p>

                @if(session('reset_url'))
                    <div class="pt-2 border-t border-emerald-500/30">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-400 mb-1.5">Direct Reset Link:</div>
                        <a href="{{ session('reset_url') }}" class="inline-flex items-center justify-center w-full px-4 py-2 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold rounded-xl text-xs transition shadow-md">
                            <i class="fa-solid fa-arrow-right-to-bracket mr-1.5"></i> Proceed to Set New Password Now &rarr;
                        </a>
                    </div>
                @endif
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs font-medium flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Form -->
        <form action="{{ route('password.email') }}" method="POST" class="space-y-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-slate-300 mb-1.5">
                    <i class="fa-solid fa-envelope text-indigo-400 mr-1"></i> Registered Email Address *
                </label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@yourbusiness.com" required autofocus
                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
            </div>

            <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> Send Password Reset Link
            </button>
        </form>

        <!-- Back to Login Navigation -->
        <div class="text-center pt-4 border-t border-slate-800/80">
            <a href="{{ route('login') }}" class="text-xs text-slate-400 hover:text-white font-semibold transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to Sign In
            </a>
        </div>
    </div>

</body>
</html>
