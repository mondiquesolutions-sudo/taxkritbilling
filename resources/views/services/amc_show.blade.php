@extends('layouts.app')
@section('title', 'AMC Contract ' . $contract->contract_number . ' | TaxKrit GST ERP')

@section('content')
<div class="space-y-6">

    <!-- Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('services.index') }}" class="text-xs text-slate-500 hover:text-slate-800">
                    &larr; Back to Services & AMC
                </a>
                <span class="text-slate-300">•</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-teal-50 text-teal-700 border border-teal-200">
                    {{ $contract->contract_type }}
                </span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-file-contract text-teal-600 mr-2.5 text-xl"></i>
                AMC Contract: {{ $contract->contract_number }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $contract->title }} &bull; Customer: <strong class="text-slate-800">{{ $contract->party ? $contract->party->name : 'N/A' }}</strong>
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-3.5 py-2 border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-print"></i>
                <span>Print Agreement</span>
            </button>
            <form action="{{ route('amc.renew', $contract->id) }}" method="POST" onsubmit="return confirm('Renew this contract for 1 year?');" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>Renew Contract (1 Year)</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Overview Cards Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Contract Details Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 pb-2 border-b flex items-center">
                <i class="fa-solid fa-circle-info text-teal-600 mr-2"></i> Contract Information
            </h3>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Contract Number:</span>
                    <span class="font-mono font-bold text-slate-900">{{ $contract->contract_number }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Contract Type:</span>
                    <span class="font-semibold text-slate-800">{{ $contract->contract_type }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Start Date:</span>
                    <span class="font-bold text-slate-800">{{ date('d M Y', strtotime($contract->start_date)) }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">End Date:</span>
                    <span class="font-bold text-slate-800">{{ date('d M Y', strtotime($contract->end_date)) }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Billing Schedule:</span>
                    <span class="text-slate-800">{{ $contract->billing_frequency }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Status:</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                        {{ $contract->status }}
                    </span>
                </div>
                <div class="flex justify-between py-2 bg-slate-50 px-3 rounded-xl border font-bold text-sm mt-3">
                    <span class="text-slate-700">Total Contract Value:</span>
                    <span class="font-mono text-teal-700">₹{{ number_format($contract->total_amount, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Customer Profile Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 pb-2 border-b flex items-center">
                <i class="fa-solid fa-user-check text-teal-600 mr-2"></i> Client & Equipment Details
            </h3>

            @if($contract->party)
            <div class="space-y-2 text-xs">
                <div class="font-bold text-base text-slate-900">{{ $contract->party->name }}</div>
                <div class="text-slate-500 flex items-center space-x-1">
                    <i class="fa-solid fa-phone text-[10px]"></i>
                    <span>{{ $contract->party->phone ?: 'No phone registered' }}</span>
                </div>
                <div class="text-slate-500 flex items-center space-x-1">
                    <i class="fa-solid fa-envelope text-[10px]"></i>
                    <span>{{ $contract->party->email ?: 'No email registered' }}</span>
                </div>
                @if($contract->party->gstin)
                <div class="text-slate-500 font-mono text-[11px]">
                    GSTIN: <span class="font-bold text-slate-800">{{ $contract->party->gstin }}</span>
                </div>
                @endif
                <div class="text-slate-600 text-[11px] pt-2 border-t">
                    Address: {{ $contract->party->billing_address ?: 'Same as office' }}
                </div>
            </div>
            @else
            <p class="text-xs text-slate-400">No party associated.</p>
            @endif

            <div class="pt-3 border-t">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Contract Scope & Notes</div>
                <p class="text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    {{ $contract->terms_and_conditions ?: 'Standard preventive maintenance contract terms apply. Routine servicing at quarterly intervals.' }}
                </p>
            </div>
        </div>

        <!-- Visits Progress Summary Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 pb-2 border-b flex items-center">
                <i class="fa-solid fa-list-check text-teal-600 mr-2"></i> Service Visits Quota
            </h3>

            <div class="text-center py-4">
                <div class="text-4xl font-black text-teal-700">
                    {{ $contract->visits_completed }} <span class="text-lg text-slate-400">/ {{ $contract->visits_per_year }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-1 font-semibold">Scheduled Routine Visits Completed</div>

                <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden border border-slate-200 mt-4">
                    @php
                        $pct = $contract->visits_per_year > 0 ? min(100, round(($contract->visits_completed / $contract->visits_per_year) * 100)) : 0;
                    @endphp
                    <div class="bg-gradient-to-r from-teal-500 to-emerald-500 h-3 rounded-full" style="width: {{ $pct }}%"></div>
                </div>
            </div>

            <div class="pt-2 text-xs text-slate-500">
                Remaining Quota: <strong class="text-slate-800">{{ max(0, $contract->visits_per_year - $contract->visits_completed) }} visits</strong> until contract expiry on {{ date('d M Y', strtotime($contract->end_date)) }}.
            </div>
        </div>

    </div>

    <!-- Logged Visits & Tickets List -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center">
                <i class="fa-solid fa-screwdriver-wrench text-teal-600 mr-2"></i> Service History & Tickets for this AMC
            </h3>
            <a href="{{ route('services.index', ['tab' => 'tickets']) }}" class="text-xs font-bold text-teal-600 hover:underline">
                View All Tickets &rarr;
            </a>
        </div>

        @if($contract->visits->isEmpty())
        <div class="p-8 text-center text-xs text-slate-500">
            No service visits logged yet for this contract.
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b">
                    <tr>
                        <th class="py-3 px-4">Ticket #</th>
                        <th class="py-3 px-4">Visit Date</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4">Technician</th>
                        <th class="py-3 px-4">Issue Description</th>
                        <th class="py-3 px-4">Resolution Notes</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @foreach($contract->visits as $v)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4 font-mono font-bold text-indigo-700">{{ $v->ticket_number }}</td>
                        <td class="py-3.5 px-4 text-slate-800">{{ date('d M Y', strtotime($v->service_date)) }}</td>
                        <td class="py-3.5 px-4 uppercase text-[10px] font-bold">{{ str_replace('_', ' ', $v->visit_type) }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $v->assigned_technician ?: 'Unassigned' }}</td>
                        <td class="py-3.5 px-4 max-w-xs truncate">{{ $v->issue_description }}</td>
                        <td class="py-3.5 px-4 max-w-xs truncate text-slate-500">{{ $v->resolution_notes ?: 'Pending completion' }}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $v->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                {{ $v->status }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

</div>
@endsection
