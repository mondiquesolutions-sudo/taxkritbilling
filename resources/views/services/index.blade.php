@extends('layouts.app')
@section('title', 'Services & AMC Contracts Management | TaxKrit GST ERP')

@section('content')
<div class="space-y-6" x-data="{ 
    activeTab: '{{ request()->query('tab', 'amc') }}', 
    showAmcModal: false, 
    showVisitModal: false, 
    showServiceModal: false,
    selectedVisitId: null,
    showStatusModal: false
}">

    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-teal-50 text-teal-700 border border-teal-200">
                    SAC 9987 Maintenance & Professional Services
                </span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-screwdriver-wrench text-teal-600 mr-2.5 text-xl"></i> Services & AMC Management Hub
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Manage Annual Maintenance Contracts (AMC), preventive maintenance schedules, technician breakdown tickets, and service billing rates.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button @click="showAmcModal = true" class="px-4 py-2 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-file-contract"></i>
                <span>+ New AMC Contract</span>
            </button>
            <button @click="showVisitModal = true" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-calendar-check"></i>
                <span>+ Log Service Ticket</span>
            </button>
            <button @click="showServiceModal = true" class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-plus text-teal-600"></i>
                <span>+ Add Service</span>
            </button>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                <span class="font-semibold uppercase tracking-wider text-[11px]">Active AMCs</span>
                <div class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-file-shield"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-slate-900">{{ $activeAmcsCount }}</div>
            <div class="text-[11px] text-teal-600 font-semibold mt-1">Contracts In Force</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                <span class="font-semibold uppercase tracking-wider text-[11px]">Annual AMC Value</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-emerald-700">₹{{ number_format($totalAmcValue, 2) }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Contracted Revenue</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                <span class="font-semibold uppercase tracking-wider text-[11px]">Expiring in 30 Days</span>
                <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
            <div class="text-2xl font-black {{ $expiringSoonCount > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $expiringSoonCount }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Renewal Follow-ups Due</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                <span class="font-semibold uppercase tracking-wider text-[11px]">Open Service Tickets</span>
                <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-ticket"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-indigo-700">{{ $pendingVisitsCount }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Technician Visits Scheduled</div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="border-b border-slate-200 flex space-x-6 text-sm font-bold">
        <button @click="activeTab = 'amc'" :class="activeTab === 'amc' ? 'text-teal-600 border-b-2 border-teal-600 pb-3' : 'text-slate-500 hover:text-slate-800 pb-3 border-b-2 border-transparent'" class="flex items-center space-x-2 transition">
            <i class="fa-solid fa-file-contract"></i>
            <span>Annual Maintenance Contracts ({{ $amcContracts->count() }})</span>
        </button>
        <button @click="activeTab = 'tickets'" :class="activeTab === 'tickets' ? 'text-teal-600 border-b-2 border-teal-600 pb-3' : 'text-slate-500 hover:text-slate-800 pb-3 border-b-2 border-transparent'" class="flex items-center space-x-2 transition">
            <i class="fa-solid fa-screwdriver-wrench"></i>
            <span>Service Visits & Tickets ({{ $visits->count() }})</span>
        </button>
        <button @click="activeTab = 'catalog'" :class="activeTab === 'catalog' ? 'text-teal-600 border-b-2 border-teal-600 pb-3' : 'text-slate-500 hover:text-slate-800 pb-3 border-b-2 border-transparent'" class="flex items-center space-x-2 transition">
            <i class="fa-solid fa-list-check"></i>
            <span>Services Catalog & Rates ({{ $services->count() }})</span>
        </button>
    </div>

    <!-- TAB 1: AMC Contracts -->
    <div x-show="activeTab === 'amc'" class="space-y-4">
        @if($amcContracts->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-file-contract"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800">No AMC Contracts Created Yet</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Sign comprehensive or preventive Annual Maintenance Contracts with your clients. Track routine visits, renewal dates, and billing.
            </p>
            <button @click="showAmcModal = true" class="mt-4 px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl transition">
                + Create First AMC Contract
            </button>
        </div>
        @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Contract #</th>
                            <th class="py-3 px-4">Title & Type</th>
                            <th class="py-3 px-4">Customer</th>
                            <th class="py-3 px-4">Contract Validity</th>
                            <th class="py-3 px-4 text-right">Value (₹)</th>
                            <th class="py-3 px-4">Visits Progress</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach($amcContracts as $c)
                        @php
                            $daysLeft = now()->diffInDays($c->end_date, false);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                <a href="{{ route('amc.show', $c->id) }}" class="text-teal-600 hover:underline">
                                    {{ $c->contract_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $c->title }}</div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    {{ $c->contract_type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $c->party ? $c->party->name : 'N/A' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $c->party ? $c->party->phone : '' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="text-slate-800">{{ date('d M Y', strtotime($c->start_date)) }} — {{ date('d M Y', strtotime($c->end_date)) }}</div>
                                @if($daysLeft < 0)
                                    <span class="text-[10px] font-bold text-rose-600">Expired {{ abs($daysLeft) }} days ago</span>
                                @elseif($daysLeft <= 30)
                                    <span class="text-[10px] font-bold text-amber-600">Expires in {{ $daysLeft }} days</span>
                                @else
                                    <span class="text-[10px] text-slate-400">{{ $daysLeft }} days remaining</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format($c->total_amount, 2) }}
                                <div class="text-[10px] text-slate-400 font-normal">Inc 18% GST</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center space-x-2">
                                    <div class="w-16 bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200">
                                        @php
                                            $pct = $c->visits_per_year > 0 ? min(100, round(($c->visits_completed / $c->visits_per_year) * 100)) : 0;
                                        @endphp
                                        <div class="bg-teal-500 h-2 rounded-full" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-700">{{ $c->visits_completed }}/{{ $c->visits_per_year }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($c->status === 'active')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Active
                                    </span>
                                @elseif($c->status === 'expiring_soon')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Expiring
                                    </span>
                                @elseif($c->status === 'expired')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Expired
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        {{ ucfirst($c->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end space-x-2">
                                    <a href="{{ route('amc.show', $c->id) }}" class="p-1.5 text-slate-500 hover:text-teal-600 rounded-lg hover:bg-slate-100 transition" title="View Agreement & Visits">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <form action="{{ route('amc.renew', $c->id) }}" method="POST" onsubmit="return confirm('Renew this AMC contract for 1 more year?');" class="inline">
                                        @csrf
                                        <button type="submit" class="p-1.5 text-slate-500 hover:text-emerald-600 rounded-lg hover:bg-slate-100 transition" title="Renew 1 Year">
                                            <i class="fa-solid fa-arrows-rotate"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- TAB 2: Service Visits & Tickets -->
    <div x-show="activeTab === 'tickets'" class="space-y-4">
        @if($visits->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800">No Service Tickets Logged Yet</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Schedule routine AMC service visits, track breakdown calls, and log technician field resolutions.
            </p>
            <button @click="showVisitModal = true" class="mt-4 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition">
                + Log Service Ticket
            </button>
        </div>
        @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Ticket #</th>
                            <th class="py-3 px-4">Customer & AMC</th>
                            <th class="py-3 px-4">Visit Type</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Technician</th>
                            <th class="py-3 px-4">Issue / Scope</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Update Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach($visits as $v)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-indigo-700">
                                {{ $v->ticket_number }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $v->party ? $v->party->name : 'Walk-in Customer' }}</div>
                                @if($v->contract)
                                    <div class="text-[10px] font-mono text-teal-600 font-bold">AMC: {{ $v->contract->contract_number }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $v->visit_type === 'breakdown' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                    {{ str_replace('_', ' ', $v->visit_type) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-800">
                                {{ date('d M Y', strtotime($v->service_date)) }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-800 font-medium">
                                <i class="fa-solid fa-user-gear text-slate-400 mr-1"></i> {{ $v->assigned_technician ?: 'Unassigned' }}
                            </td>
                            <td class="py-3.5 px-4 max-w-xs truncate text-slate-600">
                                {{ $v->issue_description }}
                            </td>
                            <td class="py-3.5 px-4">
                                <form action="{{ route('services.visit.status', $v->id) }}" method="POST">
                                    @csrf
                                    <select name="status" onchange="this.form.submit()" class="text-xs border rounded-lg px-2 py-1 {{ $v->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border-emerald-300 font-bold' : ($v->status === 'in_progress' ? 'bg-blue-50 text-blue-700 border-blue-300' : 'bg-amber-50 text-amber-700 border-amber-300') }}">
                                        <option value="scheduled" {{ $v->status === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                                        <option value="in_progress" {{ $v->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                        <option value="completed" {{ $v->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ $v->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format($v->cost, 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- TAB 3: Services Catalog & Rates -->
    <div x-show="activeTab === 'catalog'" class="space-y-4">
        <div class="flex items-center justify-between pb-2">
            <p class="text-xs text-slate-500">Service master with SAC 9987 codes, billing frequencies, and default GST rates.</p>
            <button @click="showServiceModal = true" class="px-3.5 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl transition">
                + Add Service to Master
            </button>
        </div>

        @if($services->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-list-check"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800">No Services in Catalog</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Add maintenance services, repair rates, installation charges, or consulting packages to invoice directly.
            </p>
            <button @click="showServiceModal = true" class="mt-4 px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl transition">
                + Add First Service
            </button>
        </div>
        @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Service Name & Code</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">SAC Code</th>
                            <th class="py-3 px-4">Billing Type</th>
                            <th class="py-3 px-4 text-right">Standard Rate (₹)</th>
                            <th class="py-3 px-4 text-right">GST Rate</th>
                            <th class="py-3 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach($services as $s)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                <div>{{ $s->service_name }}</div>
                                @if($s->service_code)
                                    <div class="text-[10px] font-mono text-slate-400">{{ $s->service_code }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $s->category }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800">
                                {{ $s->sac_code }}
                            </td>
                            <td class="py-3.5 px-4 capitalize text-slate-600">
                                {{ str_replace('_', ' ', $s->billing_type) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format($s->price, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-teal-700 font-bold">
                                {{ $s->gst_rate }}%
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Active
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- Modal: New AMC Contract -->
    <div x-show="showAmcModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-xl p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-file-contract text-teal-600 mr-2"></i> Create Annual Maintenance Contract (AMC)
                </h3>
                <button @click="showAmcModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
            </div>

            <form action="{{ route('amc.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Select Customer / Client *</label>
                    <select name="party_id" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                        <option value="">-- Choose Party --</option>
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->phone ?: 'No Phone' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Contract Title *</label>
                        <input type="text" name="title" required placeholder="e.g. Annual HVAC Maintenance 2026" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Contract Type *</label>
                        <select name="contract_type" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="Comprehensive">Comprehensive (Parts + Labor)</option>
                            <option value="Non-Comprehensive">Non-Comprehensive (Labor Only)</option>
                            <option value="Preventive">Preventive Inspection</option>
                            <option value="Labor Only">Labor Only</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Start Date *</label>
                        <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">End Date *</label>
                        <input type="date" name="end_date" value="{{ date('Y-m-d', strtotime('+1 year -1 day')) }}" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Contract Value (₹) *</label>
                        <input type="number" step="0.01" name="contract_value" value="25000" required placeholder="Excl. GST" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Billing Frequency</label>
                        <select name="billing_frequency" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="Annually">Annually (100% Upfront)</option>
                            <option value="Half-Yearly">Half-Yearly (2 Payments)</option>
                            <option value="Quarterly">Quarterly (4 Payments)</option>
                            <option value="Monthly">Monthly Retainer</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Visits per Year *</label>
                        <input type="number" name="visits_per_year" value="4" min="1" max="52" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Terms & Conditions / Scope</label>
                    <textarea name="terms_and_conditions" rows="2" placeholder="Breakdown response time: within 4 hours. Replacement parts extra..." class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t">
                    <button type="button" @click="showAmcModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-xl font-bold">Create AMC Contract</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Log Service Visit / Ticket -->
    <div x-show="showVisitModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-calendar-check text-indigo-600 mr-2"></i> Log Service Visit / Breakdown Ticket
                </h3>
                <button @click="showVisitModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
            </div>

            <form action="{{ route('services.visit.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Link to AMC Contract (Optional)</label>
                    <select name="amc_contract_id" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                        <option value="">-- General Service (No AMC) --</option>
                        @foreach($amcContracts as $c)
                            <option value="{{ $c->id }}">{{ $c->contract_number }} - {{ $c->title }} ({{ $c->party ? $c->party->name : 'N/A' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Customer (If No AMC)</label>
                        <select name="party_id" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="">-- Select Customer --</option>
                            @foreach($parties as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Visit Type *</label>
                        <select name="visit_type" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="routine_amc">Routine AMC Scheduled Visit</option>
                            <option value="breakdown">Emergency Breakdown Call</option>
                            <option value="installation">Installation & Setup</option>
                            <option value="audit">Inspection / Audit</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Service Date *</label>
                        <input type="date" name="service_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Assigned Technician</label>
                        <input type="text" name="assigned_technician" placeholder="e.g. Ramesh Kumar" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Issue / Service Scope *</label>
                    <textarea name="issue_description" required rows="2" placeholder="Quarterly servicing, filter replacement, compressor test..." class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs"></textarea>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Extra Service / Parts Cost (₹)</label>
                    <input type="number" step="0.01" name="cost" value="0.00" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono">
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t">
                    <button type="button" @click="showVisitModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold">Schedule Ticket</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Service to Catalog -->
    <div x-show="showServiceModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-list-check text-teal-600 mr-2"></i> Add Service to Master Catalog
                </h3>
                <button @click="showServiceModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
            </div>

            <form action="{{ route('services.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Service Name *</label>
                    <input type="text" name="service_name" required placeholder="e.g. Annual AC Deep Cleaning & Gas Refill" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">SAC Code *</label>
                        <input type="text" name="sac_code" value="9987" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Category *</label>
                        <select name="category" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="Maintenance">Maintenance & Repair</option>
                            <option value="Installation">Installation & Setup</option>
                            <option value="Consultancy">Consultancy & Advisory</option>
                            <option value="Software Support">Software Support</option>
                            <option value="Other">Other Services</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Billing Type *</label>
                        <select name="billing_type" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="one_time">One Time</option>
                            <option value="amc">AMC Package</option>
                            <option value="monthly">Monthly Retainer</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="annually">Annually</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Standard Price (₹) *</label>
                        <input type="number" step="0.01" name="price" value="1500.00" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">GST Rate *</label>
                        <select name="gst_rate" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="18">18% (Standard)</option>
                            <option value="12">12%</option>
                            <option value="5">5%</option>
                            <option value="0">0% (Exempt)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Service Description</label>
                    <textarea name="description" rows="2" placeholder="Scope of service, exclusions..." class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t">
                    <button type="button" @click="showServiceModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-xl font-bold">Add Service</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
