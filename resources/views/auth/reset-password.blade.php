<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - TaxKrit Enterprise ERP</title>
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
                <h1 class="text-2xl font-black text-white">Set New Password</h1>
                <p class="text-xs text-slate-400 mt-1">
                    Choose a strong, secure new password for your account.
                </p>
            </div>
        </div>

        @if(isset($errors) && $errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs font-medium space-y-1">
                @foreach($errors->all() as $error)
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                        <span>{{ $error }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Form -->
        <form action="{{ route('password.update') }}" method="POST" class="space-y-4 text-sm">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label class="block text-xs font-bold uppercase text-slate-300 mb-1.5">
                    <i class="fa-solid fa-envelope text-indigo-400 mr-1"></i> Email Address *
                </label>
                <input type="email" name="email" value="{{ old('email', $email) }}" required
                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-300 mb-1.5">
                    <i class="fa-solid fa-lock text-indigo-400 mr-1"></i> New Password *
                </label>
                <input type="password" name="password" placeholder="Minimum 6 characters" required autofocus
                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-300 mb-1.5">
                    <i class="fa-solid fa-shield text-indigo-400 mr-1"></i> Confirm New Password *
                </label>
                <input type="password" name="password_confirmation" placeholder="Re-type new password" required
                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
            </div>

            <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-check-circle"></i> Save & Update Password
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
