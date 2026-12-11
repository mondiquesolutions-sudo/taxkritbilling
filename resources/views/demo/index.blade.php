<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaxKrit GST ERP — Live Interactive Demo (Auto-Resets Every 30 Minutes)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @keyframes pulse-slow {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.9; }
        }
        .timer-glow {
            box-shadow: 0 0 25px rgba(245, 158, 11, 0.35);
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col font-sans selection:bg-indigo-500 selection:text-white">

    <!-- Top Alert Notification Bar -->
    <div class="bg-gradient-to-r from-amber-600 via-orange-600 to-amber-700 text-white py-2 px-4 text-center text-xs sm:text-sm font-semibold tracking-wide flex items-center justify-center space-x-2 shadow-lg">
        <span class="inline-block w-2.5 h-2.5 rounded-full bg-yellow-300 animate-ping"></span>
        <span>LIVE INTERACTIVE DEMO ENVIRONMENT — Pre-populated data automatically resets to original clean state every 30 minutes.</span>
    </div>

    <!-- Navigation Header -->
    <header class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white font-black text-xl shadow-md shadow-indigo-500/20">
                    T
                </div>
                <div>
                    <span class="text-xl font-black tracking-tight text-white">Tax<span class="text-indigo-400">Krit</span></span>
                    <span class="ml-2 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">Interactive Demo</span>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <a href="{{ route('login') }}" class="text-xs sm:text-sm text-slate-300 hover:text-white px-3 py-1.5 rounded-lg border border-slate-700 hover:bg-slate-800 transition">
                    Production Sign In
                </a>
                <a href="{{ route('signup') }}" class="text-xs sm:text-sm bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-4 py-1.5 rounded-lg shadow-sm transition">
                    Sign Up Free
                </a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <!-- Hero Title & Live Countdown -->
        <div class="text-center max-w-3xl mx-auto mb-10">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-400 text-xs font-semibold uppercase tracking-wider mb-4">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>30-Minute Self-Resetting Sandbox</span>
            </div>
            <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-white mb-4">
                Test Drive TaxKrit GST ERP & CA Studio
            </h1>
            <p class="text-slate-400 text-sm sm:text-base leading-relaxed">
                Experience full GST invoicing, accounting, inventory, AMC contracts, CRM pipeline, and CA AI audit tools. No credit card or registration needed — 100% interactive.
            </p>

            <!-- Live Countdown Timer Component -->
            <div class="mt-6 inline-flex flex-col sm:flex-row items-center justify-center gap-4 bg-slate-900 border border-slate-800 rounded-2xl p-4 sm:px-8 timer-glow">
                <div class="flex items-center space-x-3 text-left">
                    <div class="w-10 h-10 rounded-xl bg-orange-500/20 text-orange-400 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                    <div>
                        <div class="text-[11px] uppercase tracking-wider text-slate-400 font-bold">Automatic Clean Reset In</div>
                        <div id="countdown-display" class="font-mono text-2xl sm:text-3xl font-extrabold text-amber-400 tracking-tight">
                            --:--
                        </div>
                    </div>
                </div>

                <div class="h-8 w-px bg-slate-800 hidden sm:block"></div>

                <div class="flex items-center space-x-2">
                    <form action="{{ route('demo.reset') }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center space-x-2 px-4 py-2 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 border border-amber-500/30 text-xs font-bold transition shadow-sm">
                            <i class="fa-solid fa-rotate"></i>
                            <span>Reset Data Now</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="max-w-3xl mx-auto mb-8 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm flex items-center space-x-3">
                <i class="fa-solid fa-circle-check text-emerald-400 text-lg"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="max-w-3xl mx-auto mb-8 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm flex items-center space-x-3">
                <i class="fa-solid fa-triangle-exclamation text-rose-400 text-lg"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- 2 Main 1-Click Launch Panels -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-5xl mx-auto">

            <!-- Panel 1: Business ERP & GST Suite -->
            <div class="relative bg-gradient-to-b from-slate-900 via-slate-900 to-slate-950 border border-indigo-500/30 rounded-3xl p-6 sm:p-8 shadow-2xl flex flex-col justify-between hover:border-indigo-500/60 transition group">
                <div class="absolute top-4 right-4 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                    Business Suite
                </div>

                <div>
                    <div class="w-14 h-14 rounded-2xl bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 transition">
                        <i class="fa-solid fa-building-circle-check"></i>
                    </div>

                    <h2 class="text-2xl font-black text-white mb-2">Business GST ERP Demo</h2>
                    <p class="text-slate-400 text-xs sm:text-sm mb-6 leading-relaxed">
                        Full end-to-end billing, automated tax invoicing, 7 invoice designs, inventory management, services, and sales CRM pipeline.
                    </p>

                    <div class="space-y-3 mb-8">
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-emerald-400 text-sm"></i>
                            <span>GST 1, 2, 3B Returns & Real-Time Tax Center</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-emerald-400 text-sm"></i>
                            <span>Multi-Unit Stock & HSN Inventory Management</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-emerald-400 text-sm"></i>
                            <span>Services Catalog & AMC Contracts with Visit Tracker</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-emerald-400 text-sm"></i>
                            <span>Visual 7-Stage CRM Lead Kanban Pipeline</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-emerald-400 text-sm"></i>
                            <span>PDF Invoicing, WhatsApp Sharing & 7 Indian Gateways</span>
                        </div>
                    </div>
                </div>

                <div>
                    <a href="{{ route('demo.login', ['role' => 'business']) }}" class="w-full py-3.5 px-6 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white font-bold text-sm sm:text-base flex items-center justify-center space-x-3 shadow-lg shadow-indigo-600/30 transition">
                        <span>Launch Business ERP Demo</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <p class="text-center text-[11px] text-slate-500 mt-2">
                        1-Click Instant Login as: <code class="text-indigo-300">demo@taxkritbilling.com</code>
                    </p>
                </div>
            </div>

            <!-- Panel 2: CA & Auditor Portal -->
            <div class="relative bg-gradient-to-b from-slate-900 via-slate-900 to-slate-950 border border-teal-500/30 rounded-3xl p-6 sm:p-8 shadow-2xl flex flex-col justify-between hover:border-teal-500/60 transition group">
                <div class="absolute top-4 right-4 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-500/20 text-teal-300 border border-teal-500/40">
                    CA Practice Pro
                </div>

                <div>
                    <div class="w-14 h-14 rounded-2xl bg-teal-600/20 text-teal-400 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 transition">
                        <i class="fa-solid fa-user-tie"></i>
                    </div>

                    <h2 class="text-2xl font-black text-white mb-2">CA & Auditor Studio Demo</h2>
                    <p class="text-slate-400 text-xs sm:text-sm mb-6 leading-relaxed">
                        Dedicated chartered accountant suite for multi-client audits, automated tax compliance, AI document auditing, and bank CMA reports.
                    </p>

                    <div class="space-y-3 mb-8">
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-teal-400 text-sm"></i>
                            <span>Multi-Client Tax Audit Vault & Filing Tracker</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-teal-400 text-sm"></i>
                            <span>AI Document Analyser (OCR, Math & ITC Verification)</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-teal-400 text-sm"></i>
                            <span>CMA Bank Projections with Form II-V & MPBF Limits</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-teal-400 text-sm"></i>
                            <span>UDIN Registry & Practice Fee Invoicing</span>
                        </div>
                        <div class="flex items-center space-x-3 text-xs text-slate-300">
                            <i class="fa-solid fa-check-circle text-teal-400 text-sm"></i>
                            <span>Article Assistant Task Delegation Desk</span>
                        </div>
                    </div>
                </div>

                <div>
                    <a href="{{ route('demo.login', ['role' => 'ca']) }}" class="w-full py-3.5 px-6 rounded-2xl bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 text-white font-bold text-sm sm:text-base flex items-center justify-center space-x-3 shadow-lg shadow-teal-600/30 transition">
                        <span>Launch CA Studio Demo</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <p class="text-center text-[11px] text-slate-500 mt-2">
                        1-Click Instant Login as: <code class="text-teal-300">demo.ca@taxkritbilling.com</code>
                    </p>
                </div>
            </div>

        </div>

        <!-- How 30-Minute Reset Works Banner -->
        <div class="mt-14 max-w-5xl mx-auto rounded-3xl bg-slate-900/60 border border-slate-800 p-6 sm:p-8">
            <h3 class="text-lg font-bold text-white mb-4 flex items-center space-x-2">
                <i class="fa-solid fa-shield-halved text-orange-400"></i>
                <span>How the 30-Minute Demo Sandbox Works</span>
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs sm:text-sm text-slate-400">
                <div class="bg-slate-950/60 p-4 rounded-2xl border border-slate-800/80">
                    <div class="font-bold text-white mb-1 flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-xs">1</span>
                        <span>Full Freedom to Experiment</span>
                    </div>
                    Create new invoices, add dummy products, log service tickets, and change CRM lead stages freely. You have complete admin access.
                </div>

                <div class="bg-slate-950/60 p-4 rounded-2xl border border-slate-800/80">
                    <div class="font-bold text-white mb-1 flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-orange-500/20 text-orange-400 flex items-center justify-center text-xs">2</span>
                        <span>Automated 30-Min Reversion</span>
                    </div>
                    Every 30 minutes, an automated background task clears temporary modifications and restores our realistic demo catalog and balance sheets.
                </div>

                <div class="bg-slate-950/60 p-4 rounded-2xl border border-slate-800/80">
                    <div class="font-bold text-white mb-1 flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs">3</span>
                        <span>Zero Cleanup Needed</span>
                    </div>
                    Test whatever you like without worrying about cluttering the database. Click <strong>"Reset Data Now"</strong> anytime to restore immediately.
                </div>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
        <p>&copy; {{ date('Y') }} TaxKrit Business GST ERP. All Rights Reserved. Built for Indian Businesses & Chartered Accountants.</p>
    </footer>

    <!-- Real-time Countdown Script -->
    <script>
        let remainingSeconds = {{ $status['remaining_seconds'] ?? 1800 }};
        const display = document.getElementById('countdown-display');

        function updateDisplay() {
            if (remainingSeconds <= 0) {
                display.innerText = "00:00 (Resetting...)";
                // Auto reload to trigger clean reset
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
                return;
            }

            const m = Math.floor(remainingSeconds / 60);
            const s = remainingSeconds % 60;
            display.innerText = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
            remainingSeconds--;
        }

        updateDisplay();
        setInterval(updateDisplay, 1000);

        // Heartbeat status poll every 60 seconds
        setInterval(() => {
            fetch('{{ route("demo.status") }}')
                .then(r => r.json())
                .then(d => {
                    if (d.remaining_seconds !== undefined) {
                        remainingSeconds = d.remaining_seconds;
                    }
                })
                .catch(() => {});
        }, 60000);
    </script>
</body>
</html>
