@extends('layouts.app')
@section('title', 'Business Dashboard — TaxKrit GST ERP')

@section('content')
<div class="space-y-6">

    {{-- ===== Welcome Header Banner ===== --}}
    <div class="rounded-2xl overflow-hidden shadow-sm border border-blue-900/10"
         style="background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #0284c7 100%);">
        <div class="px-6 py-5 sm:px-8 sm:py-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-blue-100 text-[11px] font-bold uppercase tracking-wider mb-2 backdrop-blur-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    Business Dashboard
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">{{ $business->business_name }}</h1>
                <div class="flex flex-wrap items-center gap-3 mt-2 text-xs sm:text-sm text-blue-100">
                    <span class="inline-flex items-center gap-1.5 bg-black/15 px-2.5 py-1 rounded-lg backdrop-blur-sm">
                        <i class="fa-solid fa-id-card text-blue-300"></i>
                        GSTIN: <strong class="font-mono text-white">{{ $business->gstin ?: 'Not Registered' }}</strong>
                    </span>
                    <span>•</span>
                    <span><i class="fa-solid fa-map-pin text-blue-300 mr-1"></i>{{ $business->city ?: 'HQ' }}, {{ $business->state_name ?: 'India' }}</span>
                    <span>•</span>
                    <span><i class="fa-solid fa-phone text-blue-300 mr-1"></i>{{ $business->phone }}</span>
                </div>
            </div>
            <div class="text-left sm:text-right bg-white/10 sm:bg-transparent p-3 sm:p-0 rounded-xl backdrop-blur-sm sm:backdrop-blur-none">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-200">Current Financial Year</div>
                <div class="text-xl sm:text-2xl font-black text-white font-mono">
                    FY {{ now()->month >= 4 ? now()->year : now()->year - 1 }}-{{ now()->month >= 4 ? (now()->year + 1) % 100 : now()->year % 100 }}
                </div>
                <div class="text-xs text-blue-200 mt-0.5"><i class="fa-regular fa-calendar mr-1"></i>{{ now()->format('l, d M Y') }}</div>
            </div>
        </div>
    </div>

    {{-- ===== Quick Actions / Quick Links Section ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-bolt"></i>
                </span>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">Quick Links & Actions</h3>
                    <p class="text-xs text-slate-500">Instant shortcuts to daily billing, purchases, tax & accounts</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
            {{-- 1. New Sales Invoice --}}
            <a href="{{ route('invoices.index', ['type' => 'sales_invoice']) }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-indigo-100 bg-indigo-50/50 hover:bg-indigo-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-indigo-100 group-hover:bg-white/20 text-indigo-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-file-invoice-dollar text-base"></i>
                </div>
                <span class="text-xs font-bold text-indigo-900 group-hover:text-white transition">New Invoice</span>
                <span class="text-[10px] text-indigo-500 group-hover:text-indigo-100 mt-0.5 transition">Sales Billing</span>
            </a>

            {{-- 2. New Purchase Bill --}}
            <a href="{{ route('invoices.index', ['type' => 'purchase_bill']) }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-sky-100 bg-sky-50/50 hover:bg-sky-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-sky-100 group-hover:bg-white/20 text-sky-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-cart-flatbed text-base"></i>
                </div>
                <span class="text-xs font-bold text-sky-900 group-hover:text-white transition">New Purchase</span>
                <span class="text-[10px] text-sky-500 group-hover:text-sky-100 mt-0.5 transition">Vendor Bills</span>
            </a>

            {{-- 3. AI Bill Upload & Scan (Special Highlight) --}}
            <a href="{{ route('invoices.index', ['type' => 'purchase_bill', 'open_upload' => 'true']) }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-purple-200 bg-purple-50 hover:bg-purple-600 text-center transition duration-150 hover:shadow-md relative overflow-hidden">
                <span class="absolute top-1 right-1 px-1.5 py-0.2 rounded-full text-[9px] font-black bg-purple-200 text-purple-800 group-hover:bg-white group-hover:text-purple-700">AI</span>
                <div class="w-10 h-10 rounded-xl bg-purple-100 group-hover:bg-white/20 text-purple-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-wand-magic-sparkles text-base"></i>
                </div>
                <span class="text-xs font-bold text-purple-900 group-hover:text-white transition">AI Bill Scan</span>
                <span class="text-[10px] text-purple-500 group-hover:text-purple-100 mt-0.5 transition">Auto-Create Bill</span>
            </a>

            {{-- 4. Quotations --}}
            <a href="{{ route('invoices.index', ['type' => 'quotation']) }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-teal-100 bg-teal-50/50 hover:bg-teal-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-teal-100 group-hover:bg-white/20 text-teal-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-file-signature text-base"></i>
                </div>
                <span class="text-xs font-bold text-teal-900 group-hover:text-white transition">Quotations</span>
                <span class="text-[10px] text-teal-500 group-hover:text-teal-100 mt-0.5 transition">Price Estimates</span>
            </a>

            {{-- 5. Sales Return / Credit Note --}}
            <a href="{{ route('invoices.index', ['type' => 'sales_return']) }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-rose-100 bg-rose-50/50 hover:bg-rose-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-rose-100 group-hover:bg-white/20 text-rose-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-rotate-left text-base"></i>
                </div>
                <span class="text-xs font-bold text-rose-900 group-hover:text-white transition">Sales Return</span>
                <span class="text-[10px] text-rose-500 group-hover:text-rose-100 mt-0.5 transition">Credit Notes</span>
            </a>

            {{-- 6. Add Client / Vendor --}}
            <a href="{{ route('parties.index') }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-pink-100 bg-pink-50/50 hover:bg-pink-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-pink-100 group-hover:bg-white/20 text-pink-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-users text-base"></i>
                </div>
                <span class="text-xs font-bold text-pink-900 group-hover:text-white transition">Clients & Vendors</span>
                <span class="text-[10px] text-pink-500 group-hover:text-pink-100 mt-0.5 transition">GST Auto-Fetch</span>
            </a>

            {{-- 7. Inventory & Items --}}
            <a href="{{ route('inventory.index') }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-cyan-100 bg-cyan-50/50 hover:bg-cyan-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-cyan-100 group-hover:bg-white/20 text-cyan-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-boxes-stacked text-base"></i>
                </div>
                <span class="text-xs font-bold text-cyan-900 group-hover:text-white transition">Inventory Stock</span>
                <span class="text-[10px] text-cyan-500 group-hover:text-cyan-100 mt-0.5 transition">HSN & Barcodes</span>
            </a>

            {{-- 8. Payments & BHIM UPI --}}
            <a href="{{ route('payments.index') }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-emerald-100 bg-emerald-50/50 hover:bg-emerald-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 group-hover:bg-white/20 text-emerald-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-money-bill-transfer text-base"></i>
                </div>
                <span class="text-xs font-bold text-emerald-900 group-hover:text-white transition">Payments</span>
                <span class="text-[10px] text-emerald-500 group-hover:text-emerald-100 mt-0.5 transition">BHIM UPI & Gateways</span>
            </a>

            {{-- 9. GST Center & Filing --}}
            <a href="{{ route('gst.center') }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-amber-100 bg-amber-50/50 hover:bg-amber-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-amber-100 group-hover:bg-white/20 text-amber-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-scale-balanced text-base"></i>
                </div>
                <span class="text-xs font-bold text-amber-900 group-hover:text-white transition">GST Center</span>
                <span class="text-[10px] text-amber-500 group-hover:text-amber-100 mt-0.5 transition">GSTR-1, 2, 3B</span>
            </a>

            {{-- 10. Accounting Reports --}}
            <a href="{{ route('reports.accounting') }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-violet-100 bg-violet-50/50 hover:bg-violet-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-violet-100 group-hover:bg-white/20 text-violet-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-chart-pie text-base"></i>
                </div>
                <span class="text-xs font-bold text-violet-900 group-hover:text-white transition">P&L & Balance</span>
                <span class="text-[10px] text-violet-500 group-hover:text-violet-100 mt-0.5 transition">Ledgers & Reports</span>
            </a>

            {{-- 11. Staff Management --}}
            <a href="{{ route('staff.index') }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-700 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-slate-200 group-hover:bg-white/20 text-slate-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-users-gear text-base"></i>
                </div>
                <span class="text-xs font-bold text-slate-800 group-hover:text-white transition">Staff Roles</span>
                <span class="text-[10px] text-slate-500 group-hover:text-slate-200 mt-0.5 transition">Access Control</span>
            </a>

            {{-- 12. Support Center --}}
            <a href="{{ route('support') }}"
               class="group flex flex-col items-center justify-center p-3.5 rounded-xl border border-emerald-100 bg-emerald-50/50 hover:bg-emerald-600 text-center transition duration-150 hover:shadow-md">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 group-hover:bg-white/20 text-emerald-700 group-hover:text-white flex items-center justify-center mb-2 transition">
                    <i class="fa-solid fa-headset text-base"></i>
                </div>
                <span class="text-xs font-bold text-emerald-900 group-hover:text-white transition">Support Help</span>
                <span class="text-[10px] text-emerald-500 group-hover:text-emerald-100 mt-0.5 transition">24x7 Assistance</span>
            </a>
        </div>
    </div>

    {{-- ===== Key KPI Summary Cards ===== --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @php
        $kpis = [
            [
                'label' => 'Sales This Month',
                'value' => '₹' . number_format($stats['sales_this_month'], 2),
                'sub'   => $stats['sales_count'] . ' invoices generated',
                'icon'  => 'fa-file-invoice-dollar',
                'color' => 'indigo',
                'link'  => route('invoices.index', ['type' => 'sales_invoice'])
            ],
            [
                'label' => 'Purchase This Month',
                'value' => '₹' . number_format($stats['purchase_this_month'], 2),
                'sub'   => $stats['purchase_count'] . ' bills recorded',
                'icon'  => 'fa-cart-flatbed',
                'color' => 'sky',
                'link'  => route('invoices.index', ['type' => 'purchase_bill'])
            ],
            [
                'label' => 'Receivable (Dr)',
                'value' => '₹' . number_format($stats['outstanding_dr'], 2),
                'sub'   => 'Outstanding from clients',
                'icon'  => 'fa-arrow-down-to-line',
                'color' => 'emerald',
                'link'  => route('parties.index', ['type' => 'client'])
            ],
            [
                'label' => 'Payable (Cr)',
                'value' => '₹' . number_format($stats['outstanding_cr'], 2),
                'sub'   => 'Outstanding to vendors',
                'icon'  => 'fa-arrow-up-from-line',
                'color' => 'rose',
                'link'  => route('parties.index', ['type' => 'vendor'])
            ],
        ];
        $colorStyles = [
            'indigo'  => ['bg' => 'bg-indigo-50',  'text' => 'text-indigo-600',  'border' => 'border-indigo-100'],
            'sky'     => ['bg' => 'bg-sky-50',     'text' => 'text-sky-600',     'border' => 'border-sky-100'],
            'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'border' => 'border-emerald-100'],
            'rose'    => ['bg' => 'bg-rose-50',    'text' => 'text-rose-600',    'border' => 'border-rose-100'],
        ];
        @endphp

        @foreach($kpis as $kpi)
        @php $style = $colorStyles[$kpi['color']]; @endphp
        <a href="{{ $kpi['link'] }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 hover:shadow-md transition group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase text-slate-500 tracking-wide">{{ $kpi['label'] }}</span>
                <span class="w-9 h-9 rounded-xl {{ $style['bg'] }} {{ $style['text'] }} {{ $style['border'] }} border flex items-center justify-center group-hover:scale-105 transition-transform">
                    <i class="fa-solid {{ $kpi['icon'] }} text-sm"></i>
                </span>
            </div>
            <div class="text-2xl font-black text-slate-900 font-mono tracking-tight">{{ $kpi['value'] }}</div>
            <div class="text-xs text-slate-500 mt-1.5 flex items-center gap-1">
                <span>{{ $kpi['sub'] }}</span>
                <i class="fa-solid fa-arrow-right text-[10px] opacity-0 group-hover:opacity-100 transition-opacity"></i>
            </div>
        </a>
        @endforeach
    </div>

    {{-- ===== Main Grid: Recent Activity & Compliance Summary ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left 2/3: Recent Invoices & Bills Table --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </span>
                    <h3 class="font-bold text-slate-900 text-sm">Recent Invoices, Bills & Vouchers</h3>
                </div>
                <a href="{{ route('invoices.index') }}" class="text-xs text-indigo-600 font-bold hover:text-indigo-800 transition inline-flex items-center gap-1">
                    View All Documents <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($recentInvoices as $inv)
                <div class="flex items-center gap-4 px-6 py-3.5 hover:bg-slate-50/80 transition">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <a href="{{ route('invoices.show', $inv->id) }}" class="font-mono font-bold text-sm text-indigo-700 hover:underline">
                                {{ $inv->document_number }}
                            </a>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                {{ $inv->document_type === 'sales_invoice' ? 'bg-indigo-100 text-indigo-700' : ($inv->document_type === 'purchase_bill' ? 'bg-sky-100 text-sky-700' : 'bg-rose-100 text-rose-700') }}">
                                {{ str_replace('_', ' ', $inv->document_type) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase
                                {{ $inv->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($inv->payment_status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                {{ $inv->payment_status }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 flex items-center gap-2 flex-wrap">
                            <span class="font-medium text-slate-700">{{ $inv->party?->name ?? 'Direct Counter Party' }}</span>
                            <span>&bull;</span>
                            <span><i class="fa-regular fa-calendar text-[11px] mr-1"></i>{{ $inv->document_date->format('d M Y') }}</span>
                        </div>
                    </div>

                    <div class="text-right flex-shrink-0">
                        <div class="font-mono font-bold text-sm text-slate-900">₹{{ number_format($inv->grand_total, 2) }}</div>
                        @if($inv->balance_due > 0)
                            <div class="text-xs text-rose-600 font-semibold font-mono mt-0.5">Due: ₹{{ number_format($inv->balance_due, 2) }}</div>
                        @else
                            <div class="text-[11px] text-emerald-600 font-semibold mt-0.5"><i class="fa-solid fa-check mr-0.5"></i>Settled</div>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <a href="{{ route('invoices.pdf', $inv->id) }}" target="_blank"
                           class="w-8 h-8 bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white rounded-lg flex items-center justify-center transition text-xs shadow-sm"
                           title="Save / Download A4 PDF">
                            <i class="fa-solid fa-file-pdf"></i>
                        </a>
                        <a href="{{ route('invoices.show', $inv->id) }}"
                           class="w-8 h-8 bg-slate-100 text-slate-600 hover:bg-indigo-600 hover:text-white rounded-lg flex items-center justify-center transition text-xs shadow-sm"
                           title="View Document">
                            <i class="fa-solid fa-eye"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="px-6 py-12 text-center text-slate-400">
                    <i class="fa-solid fa-file-invoice text-4xl mb-3 block text-slate-300"></i>
                    <p class="text-sm font-medium text-slate-600 mb-1">No invoices or bills created yet</p>
                    <p class="text-xs text-slate-400 mb-4">Start by creating your first sales invoice or recording a purchase bill</p>
                    <a href="{{ route('invoices.index', ['type' => 'sales_invoice']) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-sm">
                        <i class="fa-solid fa-plus"></i> Create Sales Invoice
                    </a>
                </div>
                @endforelse
            </div>
        </div>

        {{-- Right 1/3: Online Payment Status, Compliance & Support Card --}}
        <div class="space-y-6">

            {{-- 0. Online Payment Transaction Status Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3.5">
                    <h4 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-globe text-indigo-600"></i>
                        Online Payment Status
                    </h4>
                    <a href="{{ route('payments.online') }}" class="text-xs text-indigo-600 font-bold hover:underline">Track All &rarr;</a>
                </div>

                <div class="grid grid-cols-3 gap-2 mb-4 text-center">
                    <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-2">
                        <div class="text-xs font-black text-emerald-700 font-mono">{{ $onlineStats['success_count'] ?? 0 }}</div>
                        <div class="text-[10px] font-bold uppercase text-emerald-600">Success</div>
                    </div>
                    <div class="rounded-xl bg-amber-50 border border-amber-100 p-2">
                        <div class="text-xs font-black text-amber-700 font-mono">{{ $onlineStats['pending_count'] ?? 0 }}</div>
                        <div class="text-[10px] font-bold uppercase text-amber-600">Pending</div>
                    </div>
                    <div class="rounded-xl bg-rose-50 border border-rose-100 p-2">
                        <div class="text-xs font-black text-rose-700 font-mono">{{ $onlineStats['failed_count'] ?? 0 }}</div>
                        <div class="text-[10px] font-bold uppercase text-rose-600">Failed</div>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs py-2 px-3 rounded-xl bg-slate-50 border border-slate-100 mb-3">
                    <span class="text-slate-500 font-semibold">Online Collected</span>
                    <span class="font-mono font-black text-emerald-700">₹{{ number_format((float) ($onlineStats['collected'] ?? 0), 2) }}</span>
                </div>

                <div class="space-y-2">
                    @forelse($recentOnlinePayments ?? [] as $op)
                        @php
                            $opBadge = match($op->status) {
                                'Success' => 'bg-emerald-100 text-emerald-700',
                                'Pending' => 'bg-amber-100 text-amber-700',
                                'Failed'  => 'bg-rose-100 text-rose-700',
                                default   => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-2 text-xs py-1.5 border-b border-slate-100 last:border-0">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $op->party?->name ?? 'Customer' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono truncate">
                                    {{ strtoupper(str_replace('_', ' ', $op->payment_mode)) }}
                                    @if($op->invoice) &bull; {{ $op->invoice->document_number }} @endif
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="font-mono font-bold text-slate-900">₹{{ number_format((float) $op->amount, 2) }}</div>
                                <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase {{ $opBadge }}">{{ $op->status }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-3 text-xs text-slate-400">No online gateway transactions yet.</div>
                    @endforelse
                </div>
            </div>

            {{-- 1. Business Profile & GST Compliance Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3.5">
                    <h4 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-indigo-600"></i>
                        Compliance & Registrations
                    </h4>
                    <a href="{{ route('business.profile') }}" class="text-xs text-indigo-600 font-semibold hover:underline">Edit</a>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">GSTIN Status</span>
                        @if($business->gstin)
                            <span class="font-mono font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded">Active &bull; Verified</span>
                        @else
                            <span class="font-medium text-amber-600 bg-amber-50 px-2 py-0.5 rounded">Unregistered</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">PAN</span>
                        <span class="font-mono font-bold text-slate-800">{{ $business->pan_number ?: 'Not Set' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">FSSAI License</span>
                        <span class="font-mono text-slate-800">{{ $business->fssai_license ?: 'N/A' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">CIN Number</span>
                        <span class="font-mono text-slate-800">{{ $business->cin_number ?: 'N/A' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-500">Active Branches</span>
                        <span class="font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded">
                            {{ $business->branches->count() }} {{ Str::plural('Branch', $business->branches->count()) }}
                        </span>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('business.branches-users') }}" class="text-xs text-indigo-600 font-bold hover:underline flex items-center gap-1">
                        <i class="fa-solid fa-code-branch"></i> Multi-Branch GSTINs →
                    </a>
                    <a href="{{ route('services.index') }}" class="text-xs text-teal-600 font-bold hover:underline flex items-center gap-1">
                        <i class="fa-solid fa-screwdriver-wrench"></i> Services & AMC →
                    </a>
                </div>
            </div>

            {{-- 2. Dedicated Support & Assistance Card --}}
            <div class="bg-gradient-to-br from-slate-900 to-indigo-950 rounded-2xl shadow-sm p-5 text-white">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-emerald-400">
                        <i class="fa-solid fa-headset text-lg"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-white">TaxKrit Support Center</h4>
                        <p class="text-[11px] text-slate-300">Dedicated GST & Software Helpdesk</p>
                    </div>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed mb-4">
                    Have questions regarding GST filing, purchase bill AI scanning, or multi-branch setup? Our support team is ready to assist.
                </p>
                <div class="flex gap-2">
                    <a href="{{ route('support') }}"
                       class="flex-1 py-2 px-3 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold text-center transition shadow-sm">
                        <i class="fa-solid fa-ticket mr-1"></i> Open Ticket
                    </a>
                    <a href="{{ route('contact.us') }}"
                       class="py-2 px-3 bg-white/10 hover:bg-white/20 text-slate-200 rounded-xl text-xs font-semibold text-center transition">
                        <i class="fa-solid fa-envelope mr-1"></i> Contact Us
                    </a>
                    <a href="tel:1800123456"
                       class="py-2 px-3 bg-white/10 hover:bg-white/20 text-slate-200 rounded-xl text-xs font-semibold text-center transition">
                        <i class="fa-solid fa-phone"></i> Call
                    </a>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
