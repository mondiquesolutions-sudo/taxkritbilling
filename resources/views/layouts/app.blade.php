<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'TaxKrit GST & ERP - Enterprise Billing, Inventory & Tax Suite')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @media print {
            .no-print, header, nav, aside, footer { display: none !important; }
            body, html { background: #fff !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }
            main { padding: 0 !important; margin: 0 !important; width: 100% !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    @include('partials.demo_banner')
    @php
        $authUser = auth()->user();
        $activeBusiness = $authUser?->getOrResolveBusiness();
        $activeLicense = $activeBusiness?->activeLicense;
    @endphp

    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Sidebar Navigation -->
        <aside class="w-full lg:w-72 bg-slate-900 text-slate-100 flex-shrink-0 no-print">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="h-10 w-10 object-contain rounded-lg bg-white p-0.5 shadow-sm">
                    <div>
                        <h1 class="font-bold text-base tracking-wide text-white">TaxKrit ERP</h1>
                        <p class="text-xs text-slate-400">GST, Inventory & Accounts</p>
                    </div>
                </div>
            </div>

            <!-- Active License Badge -->
            @if($activeLicense)
            @php
                $latestSubPayment = null;
                try {
                    $latestSubPayment = \App\Models\Payment::where('business_id', $activeBusiness->id)
                        ->where(function($q) {
                            $q->where('payment_type', 'subscription')->orWhereNull('party_id');
                        })
                        ->latest('id')
                        ->first();
                } catch (\Throwable $e) {}
            @endphp
            <div class="mx-4 mt-4 p-3 rounded-lg bg-slate-800/90 border border-slate-700 text-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-emerald-400 font-semibold"><i class="fa-solid fa-shield-halved mr-1"></i>LICENSE ACTIVE</span>
                    <span class="text-slate-400">{{ $activeLicense->daysRemaining() }}d left</span>
                </div>
                <div class="font-mono text-[11px] text-slate-300 truncate">{{ $activeLicense->license_key }}</div>
                <div class="text-[11px] text-slate-400 mt-1">
                    Web + Android ({{ count($activeLicense->activated_android_devices ?? []) }}/{{ $activeLicense->max_android_devices }} devices)
                </div>
                @if($latestSubPayment)
                <div class="mt-2 pt-2 border-t border-slate-700 flex items-center justify-between">
                    <a href="{{ route('subscription.invoice', $latestSubPayment->id) }}" target="_blank" class="text-indigo-400 hover:text-indigo-300 font-bold text-[11px] inline-flex items-center gap-1 transition" title="Download Official SaaS GST Tax Invoice">
                        <i class="fa-solid fa-file-invoice-dollar text-emerald-400"></i> Subscription Invoice &darr;
                    </a>
                </div>
                @endif
            </div>
            @endif

            @php
                $canFeature = fn(string $feature): bool => !$activeBusiness || $activeBusiness->hasFeature($feature);
                $lockedBadge = '<span class="ml-auto text-[9px] bg-rose-500/20 text-rose-300 border border-rose-500/30 px-1.5 py-0.5 rounded font-bold tracking-wide"><i class="fa-solid fa-lock mr-0.5"></i>LOCKED</span>';
            @endphp

            <nav class="p-4 space-y-1 text-sm">
                {{-- 1. Sales & Billing --}}
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-1 pb-1">Sales & Billing</div>
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 px-3 py-2 rounded-xl bg-gradient-to-r from-indigo-900/60 to-purple-900/40 text-white font-semibold hover:from-indigo-800 hover:to-purple-800 border border-indigo-500/30 {{ request()->routeIs('dashboard') ? 'ring-1 ring-indigo-400' : '' }}">
                    <i class="fa-solid fa-gauge text-amber-400 w-5"></i>
                    <span>Overview</span>
                </a>
                @if($canFeature('sales_billing'))
                <a href="{{ route('invoices.index', ['type' => 'sales_invoice']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-file-invoice-dollar text-indigo-400 w-5"></i>
                    <span>Billing & Invoices</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'proforma_invoice']) }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300">
                    <i class="fa-solid fa-file-lines text-purple-400 w-4"></i>
                    <span>Proforma & Quotations</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'sales_return']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-rotate-left text-rose-400 w-5"></i>
                    <span>Challans & Returns</span>
                </a>
                @endif
                @if($canFeature('pos_loyalty'))
                <a href="{{ route('pos.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold shadow hover:from-emerald-500 hover:to-teal-500 {{ request()->routeIs('pos.*') ? 'ring-2 ring-emerald-400' : '' }}">
                    <i class="fa-solid fa-cash-register w-5 text-amber-300"></i>
                    <span>POS & Loyalty</span>
                    <span class="ml-auto text-[9px] bg-white/20 px-1.5 py-0.5 rounded font-black tracking-wide">FAST</span>
                </a>
                @endif
                @if($canFeature('sales_billing'))
                <a href="{{ route('services.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('services.*') || request()->routeIs('amc.*') ? 'bg-slate-800 text-teal-400 font-semibold' : '' }}">
                    <i class="fa-solid fa-screwdriver-wrench text-teal-400 w-5"></i>
                    <span>Services & AMC Contracts</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'sales_invoice', 'mode' => 'service']) }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300 {{ request('mode') === 'service' ? 'bg-slate-800 text-amber-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-helmet-safety text-amber-400 w-4"></i>
                    <span>Services Invoice (SAC)</span>
                </a>
                @endif
                @if($canFeature('gem_contracts'))
                <a href="{{ route('gem-contracts.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('gem-contracts.*') ? 'bg-slate-800 text-indigo-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-landmark text-amber-300 w-5"></i>
                    <span>GeM Contracts (AI)</span>
                </a>
                @endif

                {{-- 2. Tax & Accounts --}}
                @if($canFeature('gst_compliance') || $canFeature('banking_tds') || $canFeature('accounting_reports'))
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1">Tax & Accounts</div>
                @if($canFeature('gst_compliance'))
                <a href="{{ route('gst.center') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('gst.*') ? 'bg-slate-800 text-orange-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-scale-balanced text-orange-400 w-5"></i>
                    <span>GST & Compliance</span>
                </a>
                @endif
                @if($canFeature('banking_tds'))
                <a href="{{ route('business.bank-accounts.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('business.bank-accounts.*') ? 'bg-slate-800 text-emerald-400 font-semibold' : '' }}">
                    <i class="fa-solid fa-building-columns text-emerald-400 w-5"></i>
                    <span>Banking & TDS 26Q</span>
                </a>
                <a href="{{ route('business.bank-reconciliation') }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300 {{ request()->routeIs('business.bank-reconciliation*') ? 'bg-slate-800 text-emerald-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-wand-magic-sparkles text-emerald-400 w-4"></i>
                    <span>Bank Reconciliation (AI)</span>
                </a>
                @endif
                @if($canFeature('accounting_reports'))
                <a href="{{ route('reports.accounting') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('reports.*') ? 'bg-slate-800 text-purple-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-chart-pie text-purple-400 w-5"></i>
                    <span>P&L, Balance Sheet & WA</span>
                </a>
                @endif
                @if($canFeature('gst_compliance'))
                <a href="{{ route('exchange.index') }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-indigo-300">
                    <i class="fa-solid fa-file-import text-indigo-400 w-4"></i>
                    <span>Tally & Excel Data Bridge</span>
                </a>
                @endif
                @endif

                {{-- 3. Operations --}}
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1">Operations</div>
                @if($canFeature('inventory_bom'))
                <a href="{{ route('inventory.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('inventory.index') ? 'bg-slate-800 text-cyan-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-boxes-stacked text-cyan-400 w-5"></i>
                    <span>Product Inventory</span>
                </a>
                <a href="{{ route('inventory.services') }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300 {{ request()->routeIs('inventory.services') ? 'bg-slate-800 text-amber-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-helmet-safety text-amber-400 w-4"></i>
                    <span>Service Inventory (SAC)</span>
                </a>
                @endif
                @if($canFeature('sales_billing'))
                <a href="{{ route('invoices.index', ['type' => 'purchase_order']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-clipboard-list text-amber-400 w-5"></i>
                    <span>Suppliers & POs</span>
                </a>
                <a href="{{ route('parties.index') }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300">
                    <i class="fa-solid fa-users-gear text-pink-400 w-4"></i>
                    <span>Clients & Vendors Master</span>
                </a>
                @endif
                @if($canFeature('multi_branch'))
                <a href="{{ route('business.branches-users') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('business.branches*') ? 'bg-slate-800 text-indigo-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-code-branch text-indigo-400 w-5"></i>
                    <span>Multi-GSTIN Branches</span>
                </a>
                @endif

                {{-- 4. Team & CRM --}}
                @if($canFeature('payroll_hr') || $canFeature('leave_attendance') || $canFeature('employee_portal') || $canFeature('crm_leads'))
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1">Team & CRM</div>
                @if($canFeature('payroll_hr'))
                <a href="{{ route('payroll.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('payroll.*') ? 'bg-slate-800 text-violet-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-money-check-dollar text-violet-400 w-5"></i>
                    <span>Payroll & HR</span>
                </a>
                <a href="{{ route('staff.index') }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300 {{ request()->routeIs('staff.*') ? 'bg-slate-800 text-violet-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-users text-violet-400 w-4"></i>
                    <span>Staff Directory</span>
                </a>
                @endif
                @if($canFeature('leave_attendance'))
                <a href="{{ route('payroll.index', ['tab' => 'attendance']) }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300 {{ request('tab') === 'attendance' || request('tab') === 'leaves' ? 'bg-slate-800 text-violet-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-calendar-check text-emerald-400 w-4"></i>
                    <span>Leave &amp; Attendance</span>
                </a>
                @endif
                @if($canFeature('employee_portal'))
                <a href="{{ route('employee.portal') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('employee.*') ? 'bg-slate-800 text-emerald-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-id-badge text-emerald-400 w-5"></i>
                    <span>Employee Portal</span>
                </a>
                @endif
                @if($canFeature('crm_leads'))
                <a href="{{ route('crm.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('crm.*') ? 'bg-slate-800 text-amber-400 font-semibold' : '' }}">
                    <i class="fa-solid fa-funnel-dollar text-amber-400 w-5"></i>
                    <span>Lead CRM</span>
                </a>
                @endif
                @endif

                {{-- 5. Integrations & AI --}}
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1">Integrations & AI</div>
                @if($canFeature('indian_gateways'))
                <a href="{{ route('payments.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('payments.index') ? 'bg-slate-800 text-emerald-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-money-bill-transfer text-emerald-400 w-5"></i>
                    <span>Indian Gateways</span>
                </a>
                <a href="{{ route('payments.online') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('payments.online') ? 'bg-slate-800 text-indigo-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-globe text-indigo-400 w-5"></i>
                    <span>Online Payment Tracking</span>
                </a>
                @endif
                @if($canFeature('ai_copilot'))
                <a href="{{ route('ai-copilot.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('ai-copilot.*') ? 'bg-slate-800 text-cyan-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-robot text-cyan-400 w-5"></i>
                    <span>AI Copilot</span>
                </a>
                @endif
                <a href="{{ route('business.profile') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 {{ request()->routeIs('business.profile') ? 'bg-slate-800 text-lime-300 font-semibold' : '' }}">
                    <i class="fa-solid fa-building-shield text-lime-400 w-5"></i>
                    <span>Business & Staff Settings</span>
                </a>
                <a href="{{ route('business.invoice-settings') }}" class="flex items-center space-x-3 px-3 py-1.5 pl-8 rounded-lg hover:bg-slate-800 text-xs text-slate-300">
                    <i class="fa-solid fa-palette text-pink-400 w-4"></i>
                    <span>Invoice Settings & 7 Themes</span>
                </a>

                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1">Support & Apps</div>
                <a href="{{ route('support') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 text-amber-400 hover:text-amber-300">
                    <i class="fa-solid fa-headset text-amber-400 w-5 text-base"></i>
                    <span class="text-slate-200 font-medium">Support Center</span>
                </a>
                <a href="{{ url('downloads/TaxKrit-GST-ERP.apk') }}" download class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 text-emerald-400 hover:text-emerald-300">
                    <i class="fa-brands fa-android text-emerald-400 w-5 text-base"></i>
                    <span class="text-slate-200">Android App</span>
                </a>
                <a href="{{ url('downloads/TaxKrit-GST-ERP-Setup.exe') }}" download class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800 text-sky-400 hover:text-sky-300">
                    <i class="fa-brands fa-windows text-sky-400 w-5 text-base"></i>
                    <span class="text-slate-200">Windows Software</span>
                </a>
                <div class="pt-4 mt-4 border-t border-slate-800 px-3 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-slate-400">
                    <a href="{{ route('about.us') }}" target="_blank" class="hover:text-white">About Us</a>
                    <a href="{{ route('contact.us') }}" target="_blank" class="hover:text-white">Contact Us</a>
                    <a href="{{ route('policy.refund') }}" target="_blank" class="hover:text-white">Refund Policy</a>
                    <a href="{{ route('policy.privacy') }}" target="_blank" class="hover:text-white">Privacy Policy</a>
                    <a href="{{ route('policy.terms') }}" target="_blank" class="hover:text-white">Terms &amp; Conditions</a>
                </div>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Header -->
            <header class="bg-white border-b border-slate-200 px-6 py-3.5 flex flex-wrap items-center justify-between gap-4 no-print">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">
                        {{ $activeBusiness?->business_name ?? 'TaxKrit Enterprise Suite' }}
                    </h2>
                    @if($activeBusiness)
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span><strong>HO GSTIN:</strong> {{ $activeBusiness->gstin ?: 'N/A' }}</span>
                        <span>• <strong>PAN:</strong> {{ $activeBusiness->pan_number ?: 'N/A' }}</span>
                        <span>• <strong>FSSAI:</strong> {{ $activeBusiness->fssai_license ?: 'N/A' }}</span>
                        <span>• <strong>CIN:</strong> {{ $activeBusiness->cin_number ?: 'N/A' }}</span>
                        <span>• <strong>IEC:</strong> {{ $activeBusiness->iec_code ?: 'N/A' }}</span>
                        <span>• <strong>DUNS:</strong> {{ $activeBusiness->duns_number ?: 'N/A' }}</span>
                    </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if($activeBusiness && $activeBusiness->branches->count() > 0)
                        <form action="{{ route('branches.switch') }}" method="POST" class="flex items-center gap-1.5">
                            @csrf
                            <span class="text-xs font-bold text-slate-500"><i class="fa-solid fa-code-branch text-indigo-600"></i> Active GSTIN:</span>
                            <select name="branch_id" onchange="this.form.submit()" class="border border-indigo-200 bg-indigo-50/50 rounded-lg px-2.5 py-1 text-xs font-mono font-bold text-indigo-900">
                                @foreach($activeBusiness->branches as $hdrBranch)
                                    <option value="{{ $hdrBranch->id }}" @selected((session('active_branch_id') ?? $authUser?->default_branch_id) == $hdrBranch->id)>
                                        {{ $hdrBranch->gstin }} ({{ $hdrBranch->state_code }}-{{ $hdrBranch->branch_code }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ strtoupper($authUser?->role ?? 'GUEST') }}
                    </span>

                    @if($authUser)
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-lg border text-xs text-slate-600 hover:bg-slate-100">
                                <i class="fa-solid fa-power-off"></i>
                            </button>
                        </form>
                    @endif
                </div>
            </header>

            <!-- Flash Messages -->
            <main class="flex-1 p-6">
                @if(session('success'))
                    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between no-print">
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-circle-check text-emerald-600"></i>
                            <span class="font-medium text-sm">{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between no-print">
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-lock text-rose-600"></i>
                            <span class="font-semibold text-sm">{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm no-print">
                        <p class="font-bold mb-1">Please fix the following errors:</p>
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')

            <!-- Footer: Developed by Mondique Solutions -->
            <footer class="mt-8 pt-4 border-t border-slate-200 text-center no-print">
                <p class="text-xs text-slate-400">
                    &copy; {{ date('Y') }} <strong class="text-slate-500">TaxKrit GST ERP</strong> &nbsp;•&nbsp; Powered by
                    <a href="https://mondique.in" target="_blank" class="text-indigo-500 hover:underline font-semibold">Mondique Solutions (OPC) Private Limited</a>
                    &nbsp;•&nbsp; <span class="italic">SIMPLIFY TAX. EMPOWER TOMORROW.</span>
                </p>
            </footer>
            </main>
        </div>
    </div>

    <!-- AI Voice Assistant Floating Widget for Web & Mobile -->
    <div x-data="voiceAssistant()" class="fixed bottom-6 right-6 z-50 no-print">
        <!-- Floating Speech Bubble / Response Card -->
        <div x-show="isOpen" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 scale-95"
             class="mb-3 w-80 sm:w-96 bg-slate-900 border border-slate-700 text-white rounded-2xl shadow-2xl overflow-hidden p-4">
            
            <div class="flex items-center justify-between border-b border-slate-800 pb-2 mb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-indigo-600 text-white text-xs">
                        <i class="fa-solid fa-microphone-lines"></i>
                    </span>
                    <span class="text-xs font-black tracking-wider uppercase text-amber-400">TaxKrit AI Voice Assistant</span>
                </div>
                <button @click="isOpen = false" class="text-slate-400 hover:text-white text-xs">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Speech State Animation -->
            <div class="text-center py-2" x-show="isListening">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-bold animate-pulse">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span> Listening to your voice... Speak now!
                </div>
            </div>

            <!-- Voice Transcript / Query -->
            <div x-show="transcript" class="text-xs text-slate-300 bg-slate-800/60 p-2.5 rounded-xl border border-slate-700/50 mb-2">
                <span class="text-slate-500 font-bold block mb-0.5">You said:</span>
                <span class="font-medium" x-text="transcript"></span>
            </div>

            <!-- Spoken Response -->
            <div x-show="speechResponse" class="text-xs text-amber-300 bg-amber-950/40 p-3 rounded-xl border border-amber-600/30 mb-3 leading-relaxed">
                <div class="flex items-start gap-2">
                    <i class="fa-solid fa-volume-high text-amber-400 mt-0.5"></i>
                    <span x-text="speechResponse"></span>
                </div>
            </div>

            <!-- Manual Query Input Box (Alternative to Speech) -->
            <form @submit.prevent="submitQuery(manualQuery)" class="flex gap-1.5 mt-2">
                <input type="text" x-model="manualQuery" placeholder="Ask: 'Today sale', 'Rajesh balance'..."
                       class="flex-1 bg-slate-800 border border-slate-700 rounded-xl px-3 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition">
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>
        </div>

        <!-- Floating Microphone Button -->
        <button @click="toggleVoice()"
                :class="isListening ? 'bg-rose-600 animate-bounce ring-4 ring-rose-400/50 shadow-rose-600/50' : 'bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 ring-4 ring-indigo-500/30 shadow-indigo-600/40'"
                class="w-14 h-14 rounded-full text-white shadow-2xl flex items-center justify-center transition-all transform hover:scale-105 active:scale-95 focus:outline-none"
                title="AI Voice Assistant for Invoicing & Accounting">
            <i class="fa-solid" :class="isListening ? 'fa-waveform-lines text-xl' : 'fa-microphone text-xl'"></i>
        </button>
    </div>

    <script>
    function voiceAssistant() {
        return {
            isOpen: false,
            isListening: false,
            transcript: '',
            speechResponse: '',
            manualQuery: '',
            recognition: null,

            init() {
                const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                if (SpeechRecognition) {
                    this.recognition = new SpeechRecognition();
                    this.recognition.lang = 'en-IN';
                    this.recognition.continuous = false;
                    this.recognition.interimResults = false;

                    this.recognition.onstart = () => {
                        this.isListening = true;
                        this.isOpen = true;
                    };

                    this.recognition.onresult = (event) => {
                        this.isListening = false;
                        const text = event.results[0][0].transcript;
                        this.transcript = text;
                        this.submitQuery(text);
                    };

                    this.recognition.onerror = (event) => {
                        this.isListening = false;
                        this.speechResponse = "Microphone audio not detected. You can type your command below.";
                    };

                    this.recognition.onend = () => {
                        this.isListening = false;
                    };
                }
            },

            toggleVoice() {
                this.isOpen = true;
                if (this.isListening) {
                    if (this.recognition) this.recognition.stop();
                    this.isListening = false;
                } else {
                    if (this.recognition) {
                        try {
                            this.transcript = '';
                            this.speechResponse = 'Listening...';
                            this.recognition.start();
                        } catch (e) {
                            this.isListening = false;
                        }
                    } else {
                        this.speechResponse = "Speech recognition is not supported in this browser. Please use the text input below.";
                    }
                }
            },

            async submitQuery(text) {
                if (!text || !text.trim()) return;
                this.transcript = text;
                this.manualQuery = '';
                this.speechResponse = 'Analyzing accounting query...';

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const res = await fetch('{{ route('voice-agent') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ prompt: text })
                    });
                    const data = await res.json();
                    if (data.speech_response) {
                        this.speechResponse = data.speech_response;
                        this.speakOut(data.speech_response);
                    }
                } catch (e) {
                    this.speechResponse = "Could not connect to TaxKrit AI Server.";
                }
            },

            speakOut(text) {
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = 'en-IN';
                    utterance.rate = 1.0;
                    window.speechSynthesis.speak(utterance);
                }
            }
        };
    }
    </script>

    <!-- Direct TaxKrit API Client (Sandbox.co.in GSTIN Lookup) -->
    <script type="module" src="/js/api.js"></script>
</body>
</html>
