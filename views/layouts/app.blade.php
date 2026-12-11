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
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    @php
        $authUser = auth()->user();
        $activeBusiness = $authUser?->business;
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
            <div class="mx-4 mt-4 p-3 rounded-lg bg-slate-800/90 border border-slate-700 text-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-emerald-400 font-semibold"><i class="fa-solid fa-shield-halved mr-1"></i>LICENSE ACTIVE</span>
                    <span class="text-slate-400">{{ $activeLicense->daysRemaining() }}d left</span>
                </div>
                <div class="font-mono text-[11px] text-slate-300 truncate">{{ $activeLicense->license_key }}</div>
                <div class="text-[11px] text-slate-400 mt-1">
                    Web + Android ({{ count($activeLicense->activated_android_devices ?? []) }}/{{ $activeLicense->max_android_devices }} devices)
                </div>
            </div>
            @endif

            <nav class="p-4 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl bg-gradient-to-r from-indigo-900/60 to-purple-900/40 text-white font-semibold hover:from-indigo-800 hover:to-purple-800 border border-indigo-500/30 mb-2">
                    <i class="fa-solid fa-gauge text-amber-400 w-5"></i>
                    <span>Business Dashboard</span>
                </a>

                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 px-3 pt-1 pb-1">Invoicing & Vouchers</div>
                <a href="{{ route('invoices.index', ['type' => 'sales_invoice']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-file-invoice-dollar text-indigo-400 w-5"></i>
                    <span>Sales Invoices (GST)</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'purchase_bill']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-cart-flatbed text-sky-400 w-5"></i>
                    <span>Purchase Bills (ITC)</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'sales_return']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-rotate-left text-rose-400 w-5"></i>
                    <span>Sales Return / Credit Note</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'purchase_return']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-rotate-right text-orange-400 w-5"></i>
                    <span>Purchase Return / Debit Note</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'purchase_order']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-clipboard-list text-amber-400 w-5"></i>
                    <span>Purchase Orders (PO)</span>
                </a>
                <a href="{{ route('invoices.index', ['type' => 'quotation']) }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-file-signature text-teal-400 w-5"></i>
                    <span>Quotations / Estimates</span>
                </a>
                <a href="{{ route('payments.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-money-bill-transfer text-emerald-400 w-5"></i>
                    <span>Payment Received & Gateways</span>
                </a>
                <a href="{{ route('business.invoice-settings') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-palette text-pink-400 w-5"></i>
                    <span>Invoice Settings & 7 Themes</span>
                </a>

                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1">GST & Accounting</div>
                <a href="{{ route('gst.center') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-scale-balanced text-orange-400 w-5"></i>
                    <span>GST 1, 2, 3B Reports & Filing</span>
                </a>
                <a href="{{ route('reports.accounting') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-chart-pie text-purple-400 w-5"></i>
                    <span>P&L, Balance Sheet & Reports</span>
                </a>

                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1">Masters, Staff & CA</div>
                <a href="{{ route('inventory.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-boxes-stacked text-cyan-400 w-5"></i>
                    <span>Inventory (Multi-Unit & HSN)</span>
                </a>
                <a href="{{ route('parties.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-users-gear text-pink-400 w-5"></i>
                    <span>Clients & Vendors Master</span>
                </a>
                <a href="{{ route('business.branches-users') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-code-branch text-indigo-400 w-5"></i>
                    <span>Multi-Branch GSTINs & Users</span>
                </a>
                <a href="{{ route('staff.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-users text-violet-400 w-5"></i>
                    <span>Staff Management</span>
                </a>
                <a href="{{ route('ca.index') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-user-tie text-teal-400 w-5"></i>
                    <span>CA & Auditor Access</span>
                </a>
                <a href="{{ route('support') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-headset text-emerald-400 w-5"></i>
                    <span>Support Center</span>
                </a>
                <a href="{{ route('business.profile') }}" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-slate-800">
                    <i class="fa-solid fa-building-shield text-lime-400 w-5"></i>
                    <span>Business Profile & Gateways</span>
                </a>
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

                @if($errors->any())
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

    <!-- Firebase Cloud Functions (asia-south1) Client API: uploadFileToS3, sendOtp, checkGst -->
    <script type="module" src="/js/api.js"></script>
</body>
</html>
