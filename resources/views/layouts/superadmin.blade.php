<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SuperAdmin License & SaaS Control Portal - TaxKrit')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-950 text-slate-100 antialiased min-h-screen flex flex-col">

    <!-- Top Dedicated SuperAdmin Header (Completely Isolated from Business/Client ERP) -->
    <header class="bg-slate-900 border-b border-slate-800 px-6 py-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="h-10 w-10 object-contain rounded-xl bg-white p-0.5 shadow">
            <div>
                <h1 class="font-black text-base tracking-wide text-white">TAXKRIT — SUPERADMIN CONTROL PORTAL</h1>
                <p class="text-xs text-amber-400">Strictly Isolated SaaS License, Subscription Plan & Multi-Tenant Provisioning Engine</p>
            </div>
        </div>

        @auth
        <div class="flex items-center space-x-2 text-xs">
            <a href="{{ route('superadmin.dashboard') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('superadmin.dashboard') ? 'bg-amber-500 text-slate-950 font-bold' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-gauge mr-1"></i> Dashboard
            </a>
            <a href="{{ route('superadmin.tickets') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('superadmin.tickets') ? 'bg-amber-500 text-slate-950 font-bold' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-headset mr-1"></i> Support Tickets
            </a>
            <a href="{{ route('superadmin.profile') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('superadmin.profile') ? 'bg-amber-500 text-slate-950 font-bold' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-user-shield mr-1"></i> Profile & GST
            </a>
        </div>
        @endauth

        <div class="flex items-center space-x-4">
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40">
                <i class="fa-solid fa-shield-halved mr-1"></i> GLOBAL SUPERADMIN
            </span>
            @auth
                <span class="text-xs text-slate-400">{{ auth()->user()->email }}</span>
                <form action="{{ route('superadmin.logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                        <i class="fa-solid fa-right-from-bracket mr-1"></i> Sign Out
                    </button>
                </form>
            @endauth
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto p-6 text-slate-800">
        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-200 flex items-center space-x-2 text-sm">
                <i class="fa-solid fa-circle-check text-emerald-400"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-sm">
                <p class="font-bold mb-1">Please fix the following errors:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
