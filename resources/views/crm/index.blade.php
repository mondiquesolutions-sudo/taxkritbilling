@extends('layouts.app')
@section('title', 'CRM & Lead Pipeline Management | TaxKrit GST ERP')

@section('content')
<div class="space-y-6" x-data="{ 
    viewMode: 'kanban', 
    showLeadModal: false, 
    showActivityModal: false,
    selectedLeadId: null
}">

    <!-- Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">
                    Sales Pipeline & Growth Engine
                </span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-funnel-dollar text-amber-500 mr-2.5 text-xl"></i> CRM & Lead Pipeline Hub
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Track prospective clients, inbound inquiries, quotation follow-ups, and convert won deals into invoicing customers in 1 click.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- View Switcher -->
            <div class="bg-slate-100 p-1 rounded-xl flex items-center space-x-1 border border-slate-200 text-xs">
                <button @click="viewMode = 'kanban'" :class="viewMode === 'kanban' ? 'bg-white shadow-sm font-bold text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="px-3 py-1.5 rounded-lg transition flex items-center space-x-1">
                    <i class="fa-solid fa-table-columns"></i>
                    <span>Pipeline</span>
                </button>
                <button @click="viewMode = 'list'" :class="viewMode === 'list' ? 'bg-white shadow-sm font-bold text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="px-3 py-1.5 rounded-lg transition flex items-center space-x-1">
                    <i class="fa-solid fa-list"></i>
                    <span>List View</span>
                </button>
                <button @click="viewMode = 'activities'" :class="viewMode === 'activities' ? 'bg-white shadow-sm font-bold text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="px-3 py-1.5 rounded-lg transition flex items-center space-x-1">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Follow-ups</span>
                </button>
            </div>

            <button @click="showLeadModal = true" class="px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-user-plus"></i>
                <span>+ Add New Lead</span>
            </button>
            <button @click="showActivityModal = true" class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-phone text-amber-500"></i>
                <span>Log Follow-up</span>
            </button>
        </div>
    </div>

    <!-- Pipeline KPI Metrics Ribbon -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-semibold uppercase text-slate-500 tracking-wider">Active Pipeline</div>
            <div class="text-xl font-black text-slate-900 mt-1">₹{{ number_format($totalPipelineValue, 2) }}</div>
            <div class="text-[10px] text-amber-600 font-bold mt-0.5">{{ $activeLeadsCount }} In-Progress Deals</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-semibold uppercase text-slate-500 tracking-wider">Won Revenue</div>
            <div class="text-xl font-black text-emerald-700 mt-1">₹{{ number_format($wonValue, 2) }}</div>
            <div class="text-[10px] text-emerald-600 font-bold mt-0.5">{{ $leads->where('stage', 'won')->count() }} Deals Closed Won</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-semibold uppercase text-slate-500 tracking-wider">Win Conversion Rate</div>
            <div class="text-xl font-black text-indigo-700 mt-1">{{ $winRate }}%</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Won vs Total Inquiries</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-semibold uppercase text-slate-500 tracking-wider">Pending Follow-ups</div>
            <div class="text-xl font-black text-rose-600 mt-1">{{ $dueFollowUps->count() }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Calls & Meetings Due</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm col-span-2 lg:col-span-1">
            <div class="text-[11px] font-semibold uppercase text-slate-500 tracking-wider">Hot Opportunities</div>
            <div class="text-xl font-black text-orange-600 mt-1">{{ $leads->where('priority', 'hot')->whereNotIn('stage', ['won', 'lost'])->count() }}</div>
            <div class="text-[10px] text-orange-600 font-bold mt-0.5">High Probability Closures</div>
        </div>
    </div>

    <!-- VIEW 1: KANBAN PIPELINE BOARD -->
    <div x-show="viewMode === 'kanban'" class="overflow-x-auto pb-4">
        <div class="flex space-x-4 min-w-[1300px]">
            @foreach($stages as $stageKey => $stageData)
            <div class="w-[280px] bg-slate-100/70 border border-slate-200 rounded-2xl p-3 flex flex-col shrink-0 max-h-[750px]">
                <!-- Column Header -->
                <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200">
                    <div class="flex items-center space-x-1.5">
                        <span class="w-2.5 h-2.5 rounded-full {{ $stageKey === 'won' ? 'bg-emerald-500' : ($stageKey === 'lost' ? 'bg-rose-500' : ($stageKey === 'proposal' ? 'bg-amber-500' : 'bg-indigo-500')) }}"></span>
                        <h4 class="text-xs font-black text-slate-800">{{ $stageData['label'] }}</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-slate-600 shadow-xs border">
                        {{ $stageData['leads']->count() }}
                    </span>
                </div>

                <!-- Column Cards Scrollable -->
                <div class="flex-1 overflow-y-auto space-y-2.5 pr-1">
                    @forelse($stageData['leads'] as $lead)
                    <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-xs hover:shadow-md transition space-y-2">
                        <div class="flex items-start justify-between">
                            <div>
                                <h5 class="text-xs font-bold text-slate-900">{{ $lead->lead_name }}</h5>
                                @if($lead->company_name)
                                    <div class="text-[10px] text-slate-500 font-semibold">{{ $lead->company_name }}</div>
                                @endif
                            </div>
                            @if($lead->priority === 'hot')
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-rose-50 text-rose-700 border border-rose-200">🔥 Hot</span>
                            @elseif($lead->priority === 'warm')
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-amber-50 text-amber-700 border border-amber-200">⚡ Warm</span>
                            @else
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-slate-100 text-slate-600">❄️ Cold</span>
                            @endif
                        </div>

                        <div class="text-[11px] text-slate-600 space-y-0.5">
                            @if($lead->phone)
                                <div class="flex items-center space-x-1">
                                    <i class="fa-solid fa-phone text-[9px] text-slate-400"></i>
                                    <span>{{ $lead->phone }}</span>
                                </div>
                            @endif
                            @if($lead->email)
                                <div class="flex items-center space-x-1 truncate">
                                    <i class="fa-solid fa-envelope text-[9px] text-slate-400"></i>
                                    <span class="truncate">{{ $lead->email }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-xs">
                            <span class="font-mono font-bold text-slate-900">₹{{ number_format($lead->estimated_value, 2) }}</span>
                            <span class="text-[10px] text-slate-400">{{ $lead->lead_source }}</span>
                        </div>

                        <!-- Stage Change & Quick Action Dropdown -->
                        <div class="flex items-center justify-between pt-1 gap-1">
                            <form action="{{ route('crm.leads.stage', $lead->id) }}" method="POST" class="w-full">
                                @csrf
                                <select name="stage" onchange="this.form.submit()" class="w-full text-[10px] bg-slate-50 border border-slate-200 rounded-lg px-1.5 py-1 text-slate-700 font-semibold">
                                    <option value="new" {{ $lead->stage === 'new' ? 'selected' : '' }}>Move: New</option>
                                    <option value="contacted" {{ $lead->stage === 'contacted' ? 'selected' : '' }}>Move: Contacted</option>
                                    <option value="qualified" {{ $lead->stage === 'qualified' ? 'selected' : '' }}>Move: Qualified</option>
                                    <option value="proposal" {{ $lead->stage === 'proposal' ? 'selected' : '' }}>Move: Proposal</option>
                                    <option value="negotiation" {{ $lead->stage === 'negotiation' ? 'selected' : '' }}>Move: Negotiation</option>
                                    <option value="won" {{ $lead->stage === 'won' ? 'selected' : '' }}>Move: Won / Closed</option>
                                    <option value="lost" {{ $lead->stage === 'lost' ? 'selected' : '' }}>Move: Lost</option>
                                </select>
                            </form>

                            @if($lead->stage === 'won' && !$lead->party_id)
                            <form action="{{ route('crm.leads.convert', $lead->id) }}" method="POST" class="shrink-0">
                                @csrf
                                <button type="submit" title="Convert to Customer Master" class="p-1 px-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">
                                    <i class="fa-solid fa-user-check"></i> Party
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="p-4 text-center text-[11px] text-slate-400">
                        No deals in this stage.
                    </div>
                    @endforelse
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- VIEW 2: LEADS DIRECTORY LIST -->
    <div x-show="viewMode === 'list'" class="space-y-4">
        @if($leads->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-users-viewfinder"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800">No Leads in Pipeline</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Capture prospective clients, inbound enquiries, or walk-ins and track deal conversion.
            </p>
            <button @click="showLeadModal = true" class="mt-4 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl transition">
                + Add First Lead
            </button>
        </div>
        @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b">
                        <tr>
                            <th class="py-3 px-4">Lead Name & Company</th>
                            <th class="py-3 px-4">Contact (Phone / Email)</th>
                            <th class="py-3 px-4">Source</th>
                            <th class="py-3 px-4">Priority</th>
                            <th class="py-3 px-4 text-right">Deal Value (₹)</th>
                            <th class="py-3 px-4">Stage</th>
                            <th class="py-3 px-4">Assigned To</th>
                            <th class="py-3 px-4 text-right">Convert / Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach($leads as $l)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                <div>{{ $l->lead_name }}</div>
                                @if($l->company_name)
                                    <div class="text-[10px] text-slate-500 font-normal">{{ $l->company_name }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-800">
                                <div>{{ $l->phone ?: 'No phone' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $l->email ?: '' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    {{ $l->lead_source }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($l->priority === 'hot')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-50 text-rose-700 border border-rose-200">Hot</span>
                                @elseif($l->priority === 'warm')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-50 text-amber-700 border border-amber-200">Warm</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-600">Cold</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format($l->estimated_value, 2) }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $l->stage === 'won' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($l->stage === 'lost' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-blue-50 text-blue-700 border border-blue-200') }}">
                                    {{ $l->stage }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 font-medium">
                                {{ $l->assigned_to ?: 'Unassigned' }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if($l->stage === 'won' && !$l->party_id)
                                <form action="{{ route('crm.leads.convert', $l->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[10px] font-bold transition">
                                        <i class="fa-solid fa-user-plus mr-1"></i> Make Customer
                                    </button>
                                </form>
                                @elseif($l->party_id)
                                    <span class="text-[10px] font-bold text-emerald-600 flex items-center justify-end">
                                        <i class="fa-solid fa-check mr-1"></i> Converted
                                    </span>
                                @else
                                    <button @click="showActivityModal = true; selectedLeadId = {{ $l->id }}" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[10px] font-semibold">
                                        + Follow-up
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- VIEW 3: FOLLOW-UPS & ACTIVITIES LOG -->
    <div x-show="viewMode === 'activities'" class="space-y-4">
        @if($activities->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800">No Activity Logs Yet</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Log customer calls, quotation meetings, WhatsApp messages, and schedule reminder tasks.
            </p>
            <button @click="showActivityModal = true" class="mt-4 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl transition">
                + Log Follow-up Activity
            </button>
        </div>
        @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b">
                        <tr>
                            <th class="py-3 px-4">Activity Type</th>
                            <th class="py-3 px-4">Subject</th>
                            <th class="py-3 px-4">Lead / Company</th>
                            <th class="py-3 px-4">Due Date</th>
                            <th class="py-3 px-4">Logged By</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach($activities as $act)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-800">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-700 border">
                                    {{ $act->activity_type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $act->subject }}</div>
                                @if($act->description)
                                    <div class="text-[10px] text-slate-500 max-w-xs truncate">{{ $act->description }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-800">
                                {{ $act->lead ? $act->lead->lead_name : 'General Prospect' }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-800">
                                {{ $act->due_date ? date('d M Y, h:i A', strtotime($act->due_date)) : 'No due date' }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $act->created_by ?: 'System' }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($act->status === 'completed')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Done
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Pending
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if($act->status === 'pending')
                                <form action="{{ route('crm.activities.complete', $act->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[10px] font-bold transition">
                                        <i class="fa-solid fa-check mr-1"></i> Mark Done
                                    </button>
                                </form>
                                @else
                                    <span class="text-[10px] text-slate-400">Completed</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- Modal: Add New Lead -->
    <div x-show="showLeadModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-xl p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-user-plus text-amber-500 mr-2"></i> Add New Lead / Sales Inquiry
                </h3>
                <button @click="showLeadModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
            </div>

            <form action="{{ route('crm.leads.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Contact Person Name *</label>
                        <input type="text" name="lead_name" required placeholder="e.g. Vikram Singhania" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Company / Organization</label>
                        <input type="text" name="company_name" placeholder="e.g. Singhania Logistics Pvt Ltd" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Mobile / WhatsApp Number</label>
                        <input type="text" name="phone" placeholder="e.g. +91 9876543210" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email Address</label>
                        <input type="email" name="email" placeholder="e.g. vikram@singhania.com" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Lead Source *</label>
                        <select name="lead_source" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="Direct Call">Direct Call</option>
                            <option value="Website Inquiry">Website Inquiry</option>
                            <option value="Referral">Client Referral</option>
                            <option value="WhatsApp">WhatsApp Message</option>
                            <option value="Social Media">Social Media</option>
                            <option value="Exhibition">Exhibition / Expo</option>
                            <option value="Cold Outreach">Cold Outreach</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Deal Priority *</label>
                        <select name="priority" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="hot">🔥 Hot (Immediate Need)</option>
                            <option value="warm" selected>⚡ Warm (In Discussion)</option>
                            <option value="cold">❄️ Cold (Future Prospect)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Estimated Value (₹) *</label>
                        <input type="number" step="0.01" name="estimated_value" value="50000" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Expected Close Date</label>
                        <input type="date" name="expected_close_date" value="{{ date('Y-m-d', strtotime('+15 days')) }}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Assigned Sales Executive</label>
                        <input type="text" name="assigned_to" value="{{ auth()->user()->name }}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Inquiry Notes / Requirements</label>
                    <textarea name="notes" rows="2" placeholder="Needs 5-user GST ERP setup with 2 branch POS terminals and annual AMC..." class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t">
                    <button type="button" @click="showLeadModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white rounded-xl font-bold">Add Lead</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Log Activity / Follow-up -->
    <div x-show="showActivityModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-phone text-amber-500 mr-2"></i> Log Follow-up / Client Interaction
                </h3>
                <button @click="showActivityModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
            </div>

            <form action="{{ route('crm.activities.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Select Lead / Opportunity *</label>
                    <select name="crm_lead_id" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                        <option value="">-- Choose Lead --</option>
                        @foreach($leads as $lead)
                            <option value="{{ $lead->id }}">{{ $lead->lead_name }} ({{ $lead->company_name ?: 'Individual' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Interaction Type *</label>
                        <select name="activity_type" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="call">Phone Call</option>
                            <option value="meeting">In-Person Meeting</option>
                            <option value="whatsapp">WhatsApp Message</option>
                            <option value="email">Email Sent</option>
                            <option value="follow_up">Scheduled Follow-up</option>
                            <option value="note">Internal Discussion Note</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Follow-up Due Date & Time</label>
                        <input type="datetime-local" name="due_date" value="{{ date('Y-m-d\TH:i', strtotime('+1 day 10:00')) }}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Subject / Objective *</label>
                    <input type="text" name="subject" required placeholder="e.g. Discuss revised quote & payment terms" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Discussion Notes</label>
                    <textarea name="description" rows="2" placeholder="Client requested 10% discount on 2-year AMC..." class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t">
                    <button type="button" @click="showActivityModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold">Log Activity</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
