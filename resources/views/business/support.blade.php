@extends('layouts.app')
@section('title', 'Support Center & Ticket Desk — TaxKrit GST ERP')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    {{-- Support Banner --}}
    <div class="rounded-2xl overflow-hidden shadow-sm" style="background: linear-gradient(120deg, #0f766e 0%, #0284c7 100%);">
        <div class="px-7 py-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-widest text-teal-200 mb-1">TaxKrit Helpdesk</div>
                <h1 class="text-2xl sm:text-3xl font-black text-white">Support Center & Ticket Management</h1>
                <p class="text-teal-100 text-sm mt-1">
                    <i class="fa-solid fa-headset mr-1"></i>
                    Track submitted queries, update ticket status, and receive real-time resolution assistance
                </p>
            </div>
            <div class="text-right">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-white/20 text-white backdrop-blur-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Support Desk Online
                </span>
            </div>
        </div>
    </div>

    {{-- 3 Support Channel Cards (Dynamically Configured by SuperAdmin) --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        {{-- Card 1: Email Desk --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-center hover:shadow-md transition">
            <div class="w-12 h-12 mx-auto bg-indigo-50 rounded-xl flex items-center justify-center mb-3">
                <i class="fa-solid fa-envelope text-indigo-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Official Support Email</h3>
            <a href="mailto:{{ $supportContacts['email'] ?? 'care@mondique.in' }}" class="text-indigo-600 font-mono text-sm hover:underline font-bold truncate block">
                {{ $supportContacts['email'] ?? 'care@mondique.in' }}
            </a>
            <p class="text-xs text-slate-500 mt-1">Expected reply within 24 hours</p>
        </div>

        {{-- Card 2: Mobile Helpline & WhatsApp --}}
        @php
            $cleanWa = preg_replace('/[^0-9]/', '', $supportContacts['whatsapp'] ?? '919999999999');
            if (strlen($cleanWa) == 10) $cleanWa = '91' . $cleanWa;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-center hover:shadow-md transition">
            <div class="w-12 h-12 mx-auto bg-emerald-50 rounded-xl flex items-center justify-center mb-3">
                <i class="fa-brands fa-whatsapp text-emerald-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Helpline & WhatsApp Desk</h3>
            <div class="space-y-0.5">
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportContacts['phone'] ?? '+919999999999') }}" class="text-slate-800 font-mono text-sm hover:underline font-bold block">
                    <i class="fa-solid fa-phone text-xs text-indigo-500 mr-1"></i>{{ $supportContacts['phone'] ?? '+91 99999 99999' }}
                </a>
                <a href="https://wa.me/{{ $cleanWa }}" target="_blank" class="text-emerald-600 font-mono text-xs hover:underline font-bold inline-flex items-center gap-1">
                    <i class="fa-brands fa-whatsapp text-xs"></i> WhatsApp: {{ $supportContacts['whatsapp'] ?? '+91 99999 99999' }} &rarr;
                </a>
            </div>
            <p class="text-xs text-slate-500 mt-1">{{ $supportContacts['hours'] ?? 'Mon-Sat, 10:00 AM - 7:00 PM IST' }}</p>
        </div>

        {{-- Card 3: Developer & Portal --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-center hover:shadow-md transition">
            <div class="w-12 h-12 mx-auto bg-sky-50 rounded-xl flex items-center justify-center mb-3">
                <i class="fa-solid fa-globe text-sky-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Developer & Updates</h3>
            <a href="{{ $supportContacts['website'] ?? 'https://mondique.in' }}" target="_blank" class="text-sky-600 text-sm hover:underline font-bold block truncate">
                {{ str_replace(['https://', 'http://'], '', $supportContacts['website'] ?? 'mondique.in') }}
            </a>
            <p class="text-xs text-slate-500 mt-1">Mondique Solutions (OPC) Private Limited</p>
        </div>
    </div>

    {{-- Main Grid: My Tickets (Left 2/3) + Create Ticket (Right 1/3) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left 2/3: Existing Tickets List with Update Rights --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-indigo-600"></i>
                    My Business Support Tickets ({{ count($tickets ?? []) }})
                </h3>
            </div>

            <div class="space-y-4">
                @forelse($tickets ?? [] as $tck)
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3"
                     x-data="{ isEditing: false }">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono font-bold text-indigo-700 text-sm">#{{ $tck->ticket_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $tck->status_badge }}">
                                {{ str_replace('_', ' ', $tck->status) }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $tck->priority_badge }}">
                                {{ $tck->priority }}
                            </span>
                            <span class="text-xs text-slate-500">
                                <i class="fa-solid fa-tag text-[10px] mr-0.5"></i>{{ ucfirst(str_replace('_', ' ', $tck->category)) }}
                            </span>
                        </div>
                        <span class="text-xs text-slate-400">
                            {{ $tck->created_at->format('d M Y, h:i A') }}
                        </span>
                    </div>

                    <h4 class="font-bold text-sm text-slate-900">{{ $tck->subject }}</h4>
                    <p class="text-xs text-slate-600 bg-slate-50 p-3 rounded-xl border border-slate-100 whitespace-pre-line leading-relaxed">
                        {{ $tck->description }}
                    </p>

                    @if($tck->resolution_notes)
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                        <strong class="text-emerald-700 block mb-0.5 flex items-center gap-1">
                            <i class="fa-solid fa-circle-check"></i> Support Desk Resolution / Reply:
                        </strong>
                        {{ $tck->resolution_notes }}
                    </div>
                    @endif

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400">
                            Submitted by <strong>{{ $tck->user?->name ?? 'Staff User' }}</strong>
                        </span>
                        <button type="button" @click="isEditing = !isEditing"
                                class="px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold rounded-lg transition border border-indigo-200 text-xs">
                            <i class="fa-solid fa-pen mr-1"></i>
                            <span x-text="isEditing ? 'Close Edit' : 'Update Ticket Rights'"></span>
                        </button>
                    </div>

                    {{-- Update Ticket Form (Update Rights for Tenant) --}}
                    <form x-show="isEditing" action="{{ route('support.ticket.update', $tck->id) }}" method="POST"
                          class="mt-3 pt-3 border-t border-slate-100 space-y-3 bg-slate-50/70 p-4 rounded-xl border border-slate-200">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Status *</label>
                                <select name="status" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs bg-white">
                                    <option value="open" {{ $tck->status === 'open' ? 'selected' : '' }}>Open</option>
                                    <option value="in_progress" {{ $tck->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                    <option value="resolved" {{ $tck->status === 'resolved' ? 'selected' : '' }}>Resolved (Self-Fixed)</option>
                                    <option value="closed" {{ $tck->status === 'closed' ? 'selected' : '' }}>Close Ticket</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Priority</label>
                                <select name="priority" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs bg-white">
                                    <option value="low" {{ $tck->priority === 'low' ? 'selected' : '' }}>Low</option>
                                    <option value="medium" {{ $tck->priority === 'medium' ? 'selected' : '' }}>Medium</option>
                                    <option value="high" {{ $tck->priority === 'high' ? 'selected' : '' }}>High</option>
                                    <option value="urgent" {{ $tck->priority === 'urgent' ? 'selected' : '' }}>Urgent</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-bold text-slate-700 mb-1">Additional Notes / Follow-up Update</label>
                                <textarea name="resolution_notes" rows="2" placeholder="Add further context, update details, or confirmation..."
                                          class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs bg-white">{{ $tck->resolution_notes }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" @click="isEditing = false" class="px-3 py-1 bg-white border border-slate-200 text-slate-600 rounded-lg text-xs font-semibold">Cancel</button>
                            <button type="submit" class="px-3.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm">Save Update</button>
                        </div>
                    </form>
                </div>
                @empty
                <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-slate-400">
                    <i class="fa-solid fa-ticket text-4xl text-slate-300 mb-3 block"></i>
                    <p class="font-bold text-slate-700 text-sm">No support tickets submitted yet</p>
                    <p class="text-xs text-slate-400 mt-1">Submit your first query using the form on the right.</p>
                </div>
                @endforelse
            </div>
        </div>

        {{-- Right 1/3: Submit Support Ticket Form --}}
        <div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sticky top-6">
                <h3 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-circle-plus text-indigo-600"></i>
                    Open New Support Ticket
                </h3>
                <form action="{{ route('support.ticket') }}" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Subject / Summary *</label>
                        <input type="text" name="subject" required placeholder="Brief description of the issue"
                               class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-600"
                               value="{{ old('subject') }}">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Category *</label>
                        <select name="category" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-600 bg-white">
                            <option value="billing_issue">Sales & Invoicing</option>
                            <option value="purchase_ai_scan">Purchase Bill & AI Scan</option>
                            <option value="gst_filing_help">GST Returns & Filing</option>
                            <option value="multi_branch">Multi-Branch GSTIN Setup</option>
                            <option value="software_bug">Technical Bug / Error</option>
                            <option value="android_app">Android Mobile App</option>
                            <option value="windows_app">Windows Software Setup</option>
                            <option value="license_activation">License & Renewal</option>
                            <option value="other">General Query</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Priority</label>
                        <select name="priority" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-600 bg-white">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium (Standard)</option>
                            <option value="high">High (Urgent)</option>
                            <option value="urgent">Critical (Production Blocker)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Detailed Description *</label>
                        <textarea name="description" rows="4" required placeholder="Describe your issue or request with invoice number or error details..."
                                  class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-600">{{ old('description') }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-sm text-xs transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-paper-plane"></i> Submit Ticket
                    </button>
                </form>
            </div>
        </div>

    </div>

    {{-- FAQs Section --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h3 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
            <i class="fa-solid fa-circle-question text-teal-600"></i>
            Frequently Asked Questions
        </h3>
        @php
        $faqs = [
            ['q' => 'How does the AI Purchase Bill Scanner work?', 'a' => 'Go to Purchase Bills in the sidebar and click "Upload Purchase Bill". Upload any PDF, JPG, or PNG vendor bill. The AI extracts the vendor name, GSTIN, invoice number, line items, and tax amounts, and creates the purchase bill entry automatically.'],
            ['q' => 'How do I generate GSTR-1, 2, and 3B reports?', 'a' => 'Navigate to GST Center from the sidebar menu. Select your filing period and click Generate. The system computes B2B, B2C, HSN summaries, and ITC credit calculations ready for filing.'],
            ['q' => 'How do I connect my BHIM UPI QR code for invoice payment?', 'a' => 'Navigate to Business Profile & Gateways from the left sidebar. Scroll to "BHIM UPI" and enter your VPA / UPI ID (e.g. yourname@upi) and payee name. Your QR code will automatically appear on all printed and PDF invoices.'],
            ['q' => 'How do I add CA or Auditor access?', 'a' => 'Go to "CA & Auditor Access" from the sidebar menu, enter your Chartered Accountant\'s ICAI registration number and email, and grant them read-only or filing authorization.'],
        ];
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($faqs as $faq)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-angle-right text-indigo-500"></i>
                    {{ $faq['q'] }}
                </div>
                <div class="text-xs text-slate-600 pl-4 leading-relaxed">
                    {{ $faq['a'] }}
                </div>
            </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
