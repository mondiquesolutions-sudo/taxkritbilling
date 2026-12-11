@extends('layouts.app')
@section('title', 'Business Dashboard — TaxKrit GST ERP')

@section('content')
@php
    $appVersion = '1.0.0';
    $apkUrl     = url('downloads/TaxKrit-GST-ERP.apk');
    $winUrl     = url('downloads/TaxKrit-GST-ERP-Setup.exe');
    $zipUrl     = url('downloads/TaxKrit-GST-ERP-Full-Codebase.zip');
@endphp

<div class="space-y-7">

    {{-- ===== Welcome Banner ===== --}}
    <div class="rounded-2xl overflow-hidden shadow-sm"
         style="background: linear-gradient(120deg, #1e3a8a 0%, #0ea5e9 100%);">
        <div class="px-7 py-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-widest text-blue-200 mb-1">Business Dashboard</div>
                <h1 class="text-2xl font-black text-white">{{ $business->business_name }}</h1>
                <div class="flex flex-wrap gap-3 mt-1 text-sm text-blue-100">
                    <span><i class="fa-solid fa-id-card mr-1"></i>GSTIN: <span class="font-mono font-bold">{{ $business->gstin ?: 'N/A' }}</span></span>
                    <span>•</span>
                    <span><i class="fa-solid fa-map-pin mr-1"></i>{{ $business->city }}, {{ $business->state_name }}</span>
                    <span>•</span>
                    <span><i class="fa-solid fa-phone mr-1"></i>{{ $business->phone }}</span>
                </div>
            </div>
            <div class="text-right">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-200">Financial Year</div>
                <div class="text-xl font-black text-white">FY {{ now()->month >= 4 ? now()->year : now()->year - 1 }}-{{ now()->month >= 4 ? now()->year + 1 : now()->year }}</div>
                <div class="text-xs text-blue-200 mt-0.5">{{ now()->format('l, d M Y') }}</div>
            </div>
        </div>
    </div>

    {{-- ===== KPI Cards ===== --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @php
        $kpis = [
            ['label' => 'Sales This Month', 'value' => '₹' . number_format($stats['sales_this_month'], 2), 'sub' => $stats['sales_count'] . ' invoices', 'icon' => 'fa-file-invoice-dollar', 'color' => 'indigo', 'link' => route('invoices.index', ['type' => 'sales_invoice'])],
            ['label' => 'Purchase This Month', 'value' => '₹' . number_format($stats['purchase_this_month'], 2), 'sub' => $stats['purchase_count'] . ' bills', 'icon' => 'fa-cart-flatbed', 'color' => 'sky', 'link' => route('invoices.index', ['type' => 'purchase_bill'])],
            ['label' => 'Receivable (Dr)', 'value' => '₹' . number_format($stats['outstanding_dr'], 2), 'sub' => 'Outstanding from clients', 'icon' => 'fa-arrow-down-to-line', 'color' => 'emerald', 'link' => route('parties.index', ['type' => 'client'])],
            ['label' => 'Payable (Cr)', 'value' => '₹' . number_format($stats['outstanding_cr'], 2), 'sub' => 'Outstanding to vendors', 'icon' => 'fa-arrow-up-from-line', 'color' => 'rose', 'link' => route('parties.index', ['type' => 'vendor'])],
        ];
        $colorMap = ['indigo' => 'bg-indigo-50 text-indigo-600 border-indigo-100', 'sky' => 'bg-sky-50 text-sky-600 border-sky-100', 'emerald' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'rose' => 'bg-rose-50 text-rose-600 border-rose-100'];
        @endphp

        @foreach($kpis as $kpi)
        <a href="{{ $kpi['link'] }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 hover:shadow-md transition group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase text-slate-500 tracking-wide">{{ $kpi['label'] }}</span>
                <span class="w-9 h-9 rounded-xl {{ $colorMap[$kpi['color']] }} border flex items-center justify-center">
                    <i class="fa-solid {{ $kpi['icon'] }} text-sm"></i>
                </span>
            </div>
            <div class="text-2xl font-black text-slate-900 font-mono">{{ $kpi['value'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $kpi['sub'] }}</div>
        </a>
        @endforeach
    </div>

    {{-- ===== Main Grid: Recent Docs + Download Links ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left 2/3: Recent Invoices --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm"><i class="fa-solid fa-clock-rotate-left text-indigo-600 mr-2"></i>Recent Invoices & Bills</h3>
                <a href="{{ route('invoices.index') }}" class="text-xs text-indigo-600 font-semibold hover:underline">View All →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentInvoices as $inv)
                <div class="flex items-center gap-4 px-5 py-3 hover:bg-slate-50 transition">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ route('invoices.show', $inv->id) }}" class="font-mono font-bold text-sm text-indigo-700 hover:underline">{{ $inv->document_number }}</a>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                {{ $inv->document_type === 'sales_invoice' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700' }}">
                                {{ $inv->document_type === 'sales_invoice' ? 'SALE' : 'PURCHASE' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold
                                {{ $inv->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($inv->payment_status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                {{ strtoupper($inv->payment_status) }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $inv->party?->name }} &bull; {{ $inv->document_date->format('d M Y') }}</div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <div class="font-mono font-bold text-sm text-slate-900">₹{{ number_format($inv->grand_total, 2) }}</div>
                        @if($inv->balance_due > 0)
                            <div class="text-xs text-rose-600 font-semibold">Due: ₹{{ number_format($inv->balance_due, 2) }}</div>
                        @endif
                    </div>
                    <div class="flex gap-1 flex-shrink-0">
                        <a href="{{ route('invoices.pdf', $inv->id) }}" target="_blank"
                           class="w-7 h-7 bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center hover:bg-rose-100 text-xs" title="Download PDF">
                            <i class="fa-solid fa-file-pdf"></i>
                        </a>
                        <a href="{{ route('invoices.show', $inv->id) }}"
                           class="w-7 h-7 bg-slate-100 text-slate-600 rounded-lg flex items-center justify-center hover:bg-slate-200 text-xs" title="View">
                            <i class="fa-solid fa-eye"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="px-5 py-10 text-center text-slate-400">
                    <i class="fa-solid fa-file-circle-plus text-3xl mb-2 block text-slate-300"></i>
                    No invoices yet. <a href="{{ route('invoices.index') }}" class="text-indigo-600 font-semibold hover:underline">Create your first invoice</a>
                </div>
                @endforelse
            </div>
        </div>

        {{-- Right 1/3: Downloads + Quick Links --}}
        <div class="space-y-5">

            {{-- ===== MOBILE APP DOWNLOAD ===== --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-600 to-teal-500 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                            <i class="fa-brands fa-android text-white text-xl"></i>
                        </div>
                        <div>
                            <div class="text-white font-black text-sm">TaxKrit Mobile App</div>
                            <div class="text-emerald-100 text-xs">Android APK — Works Offline</div>
                        </div>
                    </div>
                </div>
                <div class="px-5 py-4 space-y-3">
                    <div class="text-xs text-slate-600 leading-relaxed">
                        Full-featured GST invoicing, barcode scanning, stock management and payment collection — works <strong>offline</strong> on Android phones & tablets.
                    </div>
                    <div class="space-y-1 text-xs text-slate-500">
                        <div><i class="fa-solid fa-check text-emerald-600 mr-1.5"></i> Create Sales & Purchase invoices</div>
                        <div><i class="fa-solid fa-check text-emerald-600 mr-1.5"></i> Barcode scanner & QR payment</div>
                        <div><i class="fa-solid fa-check text-emerald-600 mr-1.5"></i> Real-time sync with this web ERP</div>
                        <div><i class="fa-solid fa-check text-emerald-600 mr-1.5"></i> Works offline — no internet needed</div>
                    </div>
                    <a href="{{ $apkUrl }}" download
                       class="flex items-center justify-center gap-2.5 w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-sm shadow-sm transition">
                        <i class="fa-solid fa-download"></i>
                        Download Android APK
                        <span class="text-[10px] opacity-80 font-normal">v{{ $appVersion }}</span>
                    </a>
                    <a href="https://play.google.com/store" target="_blank"
                       class="flex items-center justify-center gap-2 w-full py-2 border border-slate-200 text-slate-600 hover:bg-slate-50 rounded-xl text-xs font-semibold transition">
                        <i class="fa-brands fa-google-play text-emerald-600"></i>
                        Get on Google Play Store
                    </a>
                    <div class="text-[10px] text-slate-400 text-center">Enable "Install from unknown sources" in Android settings to install APK directly.</div>
                </div>
            </div>

            {{-- ===== WINDOWS SOFTWARE DOWNLOAD ===== --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                            <i class="fa-brands fa-windows text-white text-xl"></i>
                        </div>
                        <div>
                            <div class="text-white font-black text-sm">Windows Desktop App</div>
                            <div class="text-blue-100 text-xs">Windows 10/11 — Offline Installer</div>
                        </div>
                    </div>
                </div>
                <div class="px-5 py-4 space-y-3">
                    <div class="text-xs text-slate-600 leading-relaxed">
                        Full TaxKrit GST ERP on your Windows PC — includes XAMPP, MySQL, and auto-startup. No internet required after setup.
                    </div>
                    <div class="space-y-1 text-xs text-slate-500">
                        <div><i class="fa-solid fa-check text-blue-600 mr-1.5"></i> One-click offline Windows installer</div>
                        <div><i class="fa-solid fa-check text-blue-600 mr-1.5"></i> XAMPP + MySQL + Laravel bundled</div>
                        <div><i class="fa-solid fa-check text-blue-600 mr-1.5"></i> LAN sharing for multi-user offices</div>
                        <div><i class="fa-solid fa-check text-blue-600 mr-1.5"></i> Auto backup to local or cloud</div>
                    </div>
                    <a href="{{ $winUrl }}" download
                       class="flex items-center justify-center gap-2.5 w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold text-sm shadow-sm transition">
                        <i class="fa-brands fa-windows"></i>
                        Download Windows Installer (.exe)
                        <span class="text-[10px] opacity-80 font-normal">v{{ $appVersion }}</span>
                    </a>
                    <a href="{{ $zipUrl }}" download
                       class="flex items-center justify-center gap-2 w-full py-2 border border-slate-200 text-slate-600 hover:bg-slate-50 rounded-xl text-xs font-semibold transition">
                        <i class="fa-solid fa-file-zipper text-blue-600"></i>
                        Download Full Source Code (.zip)
                    </a>
                    <div class="text-[10px] text-slate-400 text-center">Windows 10/11 64-bit required. Run as Administrator during installation.</div>
                </div>
            </div>

            {{-- ===== Quick Action Links ===== --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-4">
                <h4 class="font-bold text-sm text-slate-900 mb-3"><i class="fa-solid fa-bolt text-amber-500 mr-1.5"></i>Quick Actions</h4>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <a href="{{ route('invoices.index', ['type' => 'sales_invoice']) }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold">
                        <i class="fa-solid fa-plus"></i> New Invoice
                    </a>
                    <a href="{{ route('invoices.index', ['type' => 'purchase_bill']) }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 font-semibold">
                        <i class="fa-solid fa-cart-flatbed"></i> New Purchase
                    </a>
                    <a href="{{ route('invoices.index', ['type' => 'quotation']) }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-teal-50 text-teal-700 hover:bg-teal-100 font-semibold">
                        <i class="fa-solid fa-file-signature"></i> Quotation
                    </a>
                    <a href="{{ route('parties.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-pink-50 text-pink-700 hover:bg-pink-100 font-semibold">
                        <i class="fa-solid fa-user-plus"></i> Add Party
                    </a>
                    <a href="{{ route('inventory.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-cyan-50 text-cyan-700 hover:bg-cyan-100 font-semibold">
                        <i class="fa-solid fa-boxes-stacked"></i> Inventory
                    </a>
                    <a href="{{ route('gst.center') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-orange-50 text-orange-700 hover:bg-orange-100 font-semibold">
                        <i class="fa-solid fa-scale-balanced"></i> GST Center
                    </a>
                    <a href="{{ route('reports.accounting') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-purple-50 text-purple-700 hover:bg-purple-100 font-semibold">
                        <i class="fa-solid fa-chart-pie"></i> Reports
                    </a>
                    <a href="{{ route('business.profile') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-lime-50 text-lime-700 hover:bg-lime-100 font-semibold">
                        <i class="fa-solid fa-building-shield"></i> Profile
                    </a>
                    <a href="{{ route('staff.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-violet-50 text-violet-700 hover:bg-violet-100 font-semibold">
                        <i class="fa-solid fa-users"></i> Staff
                    </a>
                    <a href="{{ route('ca.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-teal-50 text-teal-700 hover:bg-teal-100 font-semibold">
                        <i class="fa-solid fa-user-tie"></i> CA Access
                    </a>
                    <a href="{{ route('support') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold">
                        <i class="fa-solid fa-headset"></i> Support
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
