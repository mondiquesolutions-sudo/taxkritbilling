@extends('layouts.superadmin')
@section('title', 'Global Support Tickets Helpdesk — TaxKrit')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-white flex items-center gap-2.5">
                <i class="fa-solid fa-headset text-amber-400"></i>
                Global SaaS Support Tickets Helpdesk
            </h2>
            <p class="text-xs text-slate-400 mt-1">Review tenant support requests, update status, set priority, and reply with resolution notes</p>
        </div>
        <a href="{{ route('superadmin.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition">
            &larr; Back to Dashboard
        </a>
    </div>

    {{-- Filter Badges --}}
    <div class="flex flex-wrap gap-2 text-xs">
        <a href="{{ route('superadmin.tickets') }}"
           class="px-3.5 py-1.5 rounded-xl border font-bold transition {{ empty($status) ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700' }}">
            All Tickets ({{ $counts['all'] }})
        </a>
        <a href="{{ route('superadmin.tickets', ['status' => 'open']) }}"
           class="px-3.5 py-1.5 rounded-xl border font-bold transition {{ $status === 'open' ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700' }}">
            Open ({{ $counts['open'] }})
        </a>
        <a href="{{ route('superadmin.tickets', ['status' => 'in_progress']) }}"
           class="px-3.5 py-1.5 rounded-xl border font-bold transition {{ $status === 'in_progress' ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700' }}">
            In Progress ({{ $counts['in_progress'] }})
        </a>
        <a href="{{ route('superadmin.tickets', ['status' => 'resolved']) }}"
           class="px-3.5 py-1.5 rounded-xl border font-bold transition {{ $status === 'resolved' ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700' }}">
            Resolved ({{ $counts['resolved'] }})
        </a>
        <a href="{{ route('superadmin.tickets', ['status' => 'closed']) }}"
           class="px-3.5 py-1.5 rounded-xl border font-bold transition {{ $status === 'closed' ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700' }}">
            Closed ({{ $counts['closed'] }})
        </a>
    </div>

    {{-- Tenant Support Desk Channel Configuration Banner --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg text-slate-100"
         x-data="{ showSupportEdit: false }">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <h3 class="text-sm font-black text-white uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-headset text-amber-400"></i>
                        Active Tenant Support Channels (Published to Business /support)
                    </h3>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-300 pt-1">
                    <span class="inline-flex items-center gap-1.5 bg-slate-950 px-3 py-1 rounded-lg border border-slate-800">
                        <i class="fa-solid fa-phone text-indigo-400"></i>
                        <strong>Helpline:</strong> {{ $superadmin->support_phone ?? '+91 99999 99999' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slate-950 px-3 py-1 rounded-lg border border-slate-800">
                        <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                        <strong>Mobile/WhatsApp:</strong> {{ $superadmin->support_whatsapp ?? '+91 99999 99999' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slate-950 px-3 py-1 rounded-lg border border-slate-800">
                        <i class="fa-solid fa-envelope text-indigo-400"></i>
                        <strong>Support Email:</strong> {{ $superadmin->support_email ?? 'care@mondique.in' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slate-950 px-3 py-1 rounded-lg border border-slate-800">
                        <i class="fa-solid fa-clock text-amber-400"></i>
                        {{ $superadmin->support_hours ?? 'Mon-Sat, 10:00 AM - 7:00 PM IST' }}
                    </span>
                </div>
            </div>
            <div>
                <button type="button" @click="showSupportEdit = !showSupportEdit"
                        class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded-xl text-xs transition shadow flex items-center gap-1.5">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span x-text="showSupportEdit ? 'Close Channel Editor' : 'Update Support Lines'"></span>
                </button>
            </div>
        </div>

        {{-- Collapsible Quick Update Form --}}
        <div x-show="showSupportEdit" x-cloak class="mt-4 pt-4 border-t border-slate-800">
            <form action="{{ route('superadmin.support-settings.update') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Support Helpline Line *</label>
                        <input type="text" name="support_phone" value="{{ old('support_phone', $superadmin->support_phone ?? '+91 99999 99999') }}" required
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white text-xs focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Mobile / WhatsApp Number *</label>
                        <input type="text" name="support_whatsapp" value="{{ old('support_whatsapp', $superadmin->support_whatsapp ?? '+91 99999 99999') }}" required
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white text-xs focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Support Email *</label>
                        <input type="email" name="support_email" value="{{ old('support_email', $superadmin->support_email ?? 'care@mondique.in') }}" required
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white text-xs focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Working Schedule / Hours *</label>
                        <input type="text" name="support_hours" value="{{ old('support_hours', $superadmin->support_hours ?? 'Mon-Sat, 10:00 AM - 7:00 PM IST') }}" required
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white text-xs focus:outline-none focus:border-amber-500">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showSupportEdit = false" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 font-semibold">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold shadow flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i> Save & Publish Support Details
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Tickets List with Update Rights --}}
    <div class="space-y-4">
        @forelse($tickets as $tck)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg text-slate-100"
             x-data="{ isEditing: false }">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="font-mono font-black text-amber-400 text-sm">#{{ $tck->ticket_number }}</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider border {{ $tck->status_badge }}">
                        {{ str_replace('_', ' ', $tck->status) }}
                    </span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $tck->priority_badge }}">
                        {{ $tck->priority }}
                    </span>
                    <span class="text-xs text-slate-400">
                        <i class="fa-solid fa-tag text-[10px] mr-1"></i>{{ ucfirst($tck->category) }}
                    </span>
                </div>
                <div class="text-xs text-slate-400">
                    <i class="fa-regular fa-clock mr-1"></i>{{ $tck->created_at->format('d M Y, h:i A') }}
                </div>
            </div>

            <h3 class="font-bold text-base text-white mb-1.5">{{ $tck->subject }}</h3>
            <p class="text-xs text-slate-300 leading-relaxed bg-slate-950/60 p-3.5 rounded-xl border border-slate-800/80 mb-3 whitespace-pre-line">
                {{ $tck->description }}
            </p>

            {{-- Tenant Info & Existing Resolution Notes --}}
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400 pt-2 border-t border-slate-800">
                <div class="flex items-center gap-3 flex-wrap">
                    <span><i class="fa-solid fa-building text-amber-400 mr-1"></i><strong>Tenant:</strong> {{ $tck->business?->business_name ?? 'Independent' }}</span>
                    <span>•</span>
                    <span><i class="fa-solid fa-user text-slate-400 mr-1"></i><strong>Requester:</strong> {{ $tck->user?->name }} ({{ $tck->user?->email }})</span>
                </div>
                <button type="button" @click="isEditing = !isEditing"
                        class="px-3 py-1 bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 font-bold rounded-lg transition border border-amber-500/40 text-xs">
                    <i class="fa-solid fa-pen-to-square mr-1"></i>
                    <span x-text="isEditing ? 'Cancel Edit' : 'Update Ticket Rights'"></span>
                </button>
            </div>

            @if($tck->resolution_notes)
            <div class="mt-3 p-3 rounded-xl bg-emerald-950/40 border border-emerald-800/50 text-xs text-emerald-200">
                <strong class="text-emerald-400 block mb-0.5"><i class="fa-solid fa-check-double mr-1"></i>Official Support Response / Resolution:</strong>
                {{ $tck->resolution_notes }}
            </div>
            @endif

            {{-- Inline Update Form --}}
            <form x-show="isEditing" action="{{ route('superadmin.tickets.update', $tck->id) }}" method="POST"
                  class="mt-4 pt-4 border-t border-slate-800 space-y-3 bg-slate-950/80 p-4 rounded-xl border border-slate-700/60">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Ticket Status *</label>
                        <select name="status" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-white text-xs font-bold focus:outline-none focus:border-amber-500">
                            <option value="open" {{ $tck->status === 'open' ? 'selected' : '' }}>Open (New Ticket)</option>
                            <option value="in_progress" {{ $tck->status === 'in_progress' ? 'selected' : '' }}>In Progress (Under Review)</option>
                            <option value="resolved" {{ $tck->status === 'resolved' ? 'selected' : '' }}>Resolved (Issue Fixed)</option>
                            <option value="closed" {{ $tck->status === 'closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Priority Level *</label>
                        <select name="priority" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-white text-xs font-bold focus:outline-none focus:border-amber-500">
                            <option value="low" {{ $tck->priority === 'low' ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ $tck->priority === 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high" {{ $tck->priority === 'high' ? 'selected' : '' }}>High</option>
                            <option value="urgent" {{ $tck->priority === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Resolution Response / Notes to Tenant</label>
                        <textarea name="resolution_notes" rows="2" placeholder="Write response to user or resolution details..."
                                  class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-amber-500">{{ $tck->resolution_notes }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="isEditing = false" class="px-3 py-1.5 rounded-lg bg-slate-800 text-slate-300 text-xs font-semibold hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-amber-500 text-slate-950 font-black text-xs hover:bg-amber-400">Save Ticket Changes</button>
                </div>
            </form>
        </div>
        @empty
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-12 text-center text-slate-400">
            <i class="fa-solid fa-headset text-4xl text-slate-600 mb-3 block"></i>
            <p class="font-bold text-white text-base">No support tickets found</p>
            <p class="text-xs text-slate-400 mt-1">Tenant support requests will appear here with instant update controls</p>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($tickets->hasPages())
    <div class="pt-4">
        {{ $tickets->links() }}
    </div>
    @endif

</div>
@endsection
