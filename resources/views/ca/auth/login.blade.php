<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CA Login | TaxKrit CA Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#080c14] text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md">
        <!-- Brand Header -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-tr from-teal-600 to-emerald-400 items-center justify-center text-white font-black text-2xl shadow-xl shadow-teal-500/20 mb-4">
                CA
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">TaxKrit <span class="text-teal-400">CA Portal</span></h1>
            <p class="text-xs text-slate-400 mt-1">Sign in to your Chartered Accountant & Auditor Practice</p>
        </div>

        <!-- Card -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl relative overflow-hidden">
            <div class="absolute -top-24 -right-24 w-48 h-48 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>

            @if(session('info'))
                <div class="p-3 mb-5 rounded-xl bg-blue-500/10 border border-blue-500/30 text-blue-300 text-xs flex items-center">
                    <i class="fa-solid fa-circle-info mr-2"></i> {{ session('info') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-3 mb-5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">
                    <div class="font-bold flex items-center mb-1"><i class="fa-solid fa-triangle-exclamation mr-1.5"></i> Authentication Error</div>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('ca.login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Registered CA Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 pointer-events-none">
                            <i class="fa-regular fa-envelope text-sm"></i>
                        </span>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus
                            placeholder="ca.partner@firm.com"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 rounded-xl pl-10 pr-4 py-2.5 text-sm text-white placeholder-slate-500 transition">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-300">Password</label>
                        <a href="{{ route('password.request') }}" class="text-[11px] text-teal-400 hover:text-teal-300 transition">Forgot password?</a>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 pointer-events-none">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" id="ca_password" name="password" required
                            placeholder="••••••••"
                            class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 rounded-xl pl-10 pr-10 py-2.5 text-sm text-white placeholder-slate-500 transition">
                        <button type="button" onclick="togglePass()" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-500 hover:text-slate-300">
                            <i id="eye_icon" class="fa-regular fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center text-xs text-slate-400 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-[#0b0f19] border-slate-700 text-teal-500 focus:ring-teal-500 focus:ring-offset-0">
                        <span class="ml-2">Keep me signed in</span>
                    </label>
                    <span class="text-[11px] text-slate-500 font-mono">ICAI Secure</span>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 shadow-lg shadow-teal-500/20 transition-all flex items-center justify-center space-x-2">
                    <span>Sign In to CA Workspace</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-800 text-center">
                <p class="text-xs text-slate-400">
                    New Chartered Accountant or Audit Practice?
                </p>
                <a href="{{ route('ca.signup') }}" class="mt-2 inline-flex items-center text-xs font-bold text-teal-400 hover:text-teal-300">
                    <span>Register CA Practice with Subscription Plan</span>
                    <i class="fa-solid fa-arrow-right ml-1.5 text-[10px]"></i>
                </a>
            </div>
        </div>

        <div class="text-center mt-6">
            <a href="{{ route('login') }}" class="text-xs text-slate-500 hover:text-slate-400 transition">
                &larr; Switch to Business ERP / Trader Login
            </a>
        </div>
    </div>

    <script>
        function togglePass() {
            const p = document.getElementById('ca_password');
            const icon = document.getElementById('eye_icon');
            if (p.type === 'password') {
                p.type = 'text';
                icon.className = 'fa-regular fa-eye-slash text-sm';
            } else {
                p.type = 'password';
                icon.className = 'fa-regular fa-eye text-sm';
            }
        }
    </script>
</body>
</html>
