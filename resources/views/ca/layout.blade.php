<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'TaxKrit CA Portal | Chartered Accountant & Tax Consultant Suite')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        ca: {
                            50: '#f0fdfa',
                            100: '#ccfbf1',
                            500: '#14b8a6',
                            600: '#0d9488',
                            700: '#0f766e',
                            800: '#115e59',
                            900: '#134e4a',
                        },
                        darkbg: '#0a0e17',
                        darkcard: '#111827',
                        darkborder: '#1f2937',
                    }
                }
            }
        }
    </script>
    <!-- Font Awesome / Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0a0e17; }
        ::-webkit-scrollbar-thumb { background: #374151; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #4b5563; }
    </style>
</head>
<body class="bg-[#0a0e17] text-slate-100 min-h-screen flex flex-col antialiased selection:bg-teal-500 selection:text-white">
    @include('partials.demo_banner')

    <!-- Top Navigation Bar -->
    <header class="bg-[#111827]/95 backdrop-blur-md border-b border-slate-800 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <!-- Brand / Logo -->
            <div class="flex items-center space-x-3">
                <a href="{{ route('ca.dashboard') }}" class="flex items-center space-x-3 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-teal-600 to-emerald-400 flex items-center justify-center text-white font-black text-xl shadow-lg shadow-teal-500/20 group-hover:scale-105 transition-transform">
                        CA
                    </div>
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="font-extrabold text-lg text-white tracking-tight">TaxKrit <span class="text-teal-400">CA Portal</span></span>
                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-teal-500/10 text-teal-300 border border-teal-500/30 rounded-full">All-Inclusive Suite</span>
                        </div>
                        <p class="text-[11px] text-slate-400">Chartered Accountant & Tax Consultant Operating System</p>
                    </div>
                </a>
            </div>

            <!-- Right Profile / Quick Action -->
            <div class="flex items-center space-x-3">
                <a href="{{ route('dashboard') }}" class="hidden lg:inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition">
                    <i class="fa-solid fa-arrow-up-right-from-square mr-1.5 text-slate-400"></i> Open TaxKrit ERP
                </a>

                @auth
                <div class="flex items-center space-x-3 pl-3 border-l border-slate-800">
                    <div class="text-right hidden sm:block">
                        <div class="text-xs font-semibold text-white truncate max-w-[140px]">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] text-teal-400 font-mono">{{ auth()->user()->permissions_json['icai_reg_no'] ?? 'ICAI Practitioner' }}</div>
                    </div>
                    <form action="{{ route('ca.logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" title="Logout" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 flex items-center justify-center transition">
                            <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                        </button>
                    </form>
                </div>
                @endauth
            </div>
        </div>

        <!-- Full CA Practice Subnav Ribbon -->
        <div class="bg-[#0b0f19] border-t border-slate-800/80 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto flex items-center space-x-1 sm:space-x-2 overflow-x-auto py-2 text-xs font-medium no-scrollbar">
                <a href="{{ route('ca.dashboard') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.dashboard') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-chart-pie text-xs"></i>
                    <span>Overview</span>
                </a>

                <a href="{{ route('ca.clients.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.clients*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-users text-xs"></i>
                    <span>Clients</span>
                </a>

                <a href="{{ route('ca.analyser.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.analyser*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-wand-magic-sparkles text-xs text-teal-400"></i>
                    <span>AI Document Analyser</span>
                </a>

                <a href="{{ route('ca.cma.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.cma*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-file-invoice-dollar text-xs text-emerald-400"></i>
                    <span>CMA Data & Bank Projections</span>
                </a>

                <a href="{{ route('ca.reconciliation.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.reconciliation*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-code-compare text-xs text-cyan-400"></i>
                    <span>GSTR-2B Recon</span>
                </a>

                <a href="{{ route('ca.tax-audit.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.tax-audit*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-clipboard-check text-xs text-rose-400"></i>
                    <span>Tax Audit 44AB</span>
                </a>

                <a href="{{ route('ca.income-tax.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.income-tax*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-scale-balanced text-xs text-indigo-400"></i>
                    <span>Income Tax (115BAC)</span>
                </a>

                <a href="{{ route('ca.tasks.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.tasks*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-fingerprint text-xs text-violet-400"></i>
                    <span>UDIN & Tasks</span>
                </a>

                <a href="{{ route('ca.billing.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.billing*') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-receipt text-xs text-amber-400"></i>
                    <span>Fee Billing</span>
                </a>

                <div class="h-4 w-px bg-slate-800 mx-1"></div>

                <a href="{{ route('ca.subscription') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.subscription*') ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40 font-bold' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-crown text-xs text-amber-400"></i>
                    <span>Plans</span>
                </a>

                <a href="{{ route('ca.settings') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap transition flex items-center space-x-1.5 {{ request()->routeIs('ca.settings*') ? 'bg-slate-700 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <i class="fa-solid fa-gear text-xs"></i>
                    <span>Settings</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Alert Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if(session('success'))
            <div class="p-3 mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm flex items-center justify-between">
                <div class="flex items-center"><i class="fa-solid fa-circle-check mr-2 text-emerald-400"></i> {{ session('success') }}</div>
                <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3 mb-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm flex items-center justify-between">
                <div class="flex items-center"><i class="fa-solid fa-circle-exclamation mr-2 text-rose-400"></i> {{ session('error') }}</div>
                <button onclick="this.parentElement.remove()" class="text-rose-400 hover:text-white">&times;</button>
            </div>
        @endif
        @if(session('info'))
            <div class="p-3 mb-4 rounded-xl bg-blue-500/10 border border-blue-500/30 text-blue-300 text-sm flex items-center justify-between">
                <div class="flex items-center"><i class="fa-solid fa-circle-info mr-2 text-blue-400"></i> {{ session('info') }}</div>
                <button onclick="this.parentElement.remove()" class="text-blue-400 hover:text-white">&times;</button>
            </div>
        @endif
    </div>

    <!-- Main Workspace Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-[#111827] border-t border-slate-800 text-slate-400 text-xs py-6 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center space-x-2">
                <div class="w-6 h-6 rounded-lg bg-teal-600 flex items-center justify-center text-white font-bold text-xs">CA</div>
                <span class="font-bold text-slate-200">TaxKrit CA Portal</span>
                <span>&copy; {{ date('Y') }} All-Inclusive Chartered Accountant Practice Suite.</span>
            </div>
            <div class="flex items-center space-x-4">
                <span class="text-slate-500">ICAI Standards & Tax Compliance Engine</span>
                <span class="text-slate-600">•</span>
                <a href="{{ route('ca.settings') }}" class="hover:text-teal-400 transition">Firm Settings</a>
                <span class="text-slate-600">•</span>
                <a href="{{ route('ca.subscription') }}" class="hover:text-amber-400 transition">Practice Plan</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
