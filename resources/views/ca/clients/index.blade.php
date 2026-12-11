@extends('ca.layout')

@section('title', 'Client Portfolios | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight flex items-center">
                <i class="fa-solid fa-users text-teal-400 mr-2.5 text-lg"></i> Client Portfolios & Tax Filings
            </h1>
            <p class="text-xs text-slate-400 mt-1">Manage GST taxpayers, audit clients, return filing statuses & records.</p>
        </div>

        <button onclick="document.getElementById('addClientModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 shadow-lg shadow-teal-500/20 transition flex items-center justify-center space-x-2 self-start sm:self-auto">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Add New Client</span>
        </button>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
        <form action="{{ route('ca.clients.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2 relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search client by Name, Trade Name, GSTIN, PAN or City..."
                    class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl pl-9 pr-4 py-2 text-xs text-white placeholder-slate-500">
            </div>

            <div>
                <select name="status" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3 py-2 text-xs text-slate-300">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="on_hold" {{ request('status') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="flex items-center space-x-2">
                <select name="filing_frequency" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3 py-2 text-xs text-slate-300">
                    <option value="">Filing Frequency</option>
                    <option value="monthly" {{ request('filing_frequency') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                    <option value="quarterly" {{ request('filing_frequency') === 'quarterly' ? 'selected' : '' }}>Quarterly (QRMP)</option>
                    <option value="yearly" {{ request('filing_frequency') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                </select>

                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-teal-400 border border-slate-700 text-xs font-bold transition">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Clients Table Card -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
        @if($clients->isEmpty())
            <div class="text-center py-12 px-4">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-teal-500/10 text-teal-400 flex items-center justify-center text-xl mb-3">
                    <i class="fa-solid fa-user-slash"></i>
                </div>
                <h3 class="text-sm font-bold text-white">No clients found</h3>
                <p class="text-xs text-slate-400 mt-1 mb-4">Try clearing your filters or create a new client portfolio profile.</p>
                <button onclick="document.getElementById('addClientModal').classList.remove('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold bg-teal-600 hover:bg-teal-500 text-white transition">
                    + Add First Client
                </button>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Client / Business</th>
                            <th class="px-4 py-3 font-semibold">GSTIN / PAN</th>
                            <th class="px-4 py-3 font-semibold">Location</th>
                            <th class="px-4 py-3 font-semibold">Frequency</th>
                            <th class="px-4 py-3 font-semibold">GSTR-1</th>
                            <th class="px-4 py-3 font-semibold">GSTR-3B</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach($clients as $c)
                            <tr class="hover:bg-slate-800/40 transition">
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('ca.clients.show', $c->id) }}" class="font-bold text-white hover:text-teal-400 transition block text-sm">
                                        {{ $c->client_name }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 flex items-center space-x-1.5 mt-0.5">
                                        <span>{{ $c->trade_name ?: $c->business_type }}</span>
                                        @if($c->tax_audit_required)
                                            <span>&bull;</span>
                                            <span class="text-amber-400 font-semibold text-[10px]">Tax Audit 44AB</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="font-mono text-xs text-teal-300 font-medium">{{ $c->gstin ?: 'No GSTIN' }}</div>
                                    <div class="font-mono text-[10px] text-slate-400">{{ $c->pan_from_gstin ?: 'No PAN' }}</div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="text-white">{{ $c->city ?: '—' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $c->state_name ?: $c->state_code }}</div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 font-mono text-[11px]">
                                        {{ ucfirst($c->filing_frequency) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $c->gstr1_status === 'filed' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' }}">
                                        {{ $c->gstr1_status }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $c->gstr3b_status === 'filed' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' }}">
                                        {{ $c->gstr3b_status }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $c->status === 'active' ? 'bg-teal-500/10 text-teal-400' : 'bg-slate-800 text-slate-400' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $c->status === 'active' ? 'bg-teal-400' : 'bg-slate-500' }} mr-1.5"></span>
                                        {{ ucfirst($c->status) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 text-right space-x-2">
                                    <a href="{{ route('ca.clients.show', $c->id) }}" class="inline-flex items-center px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] font-semibold transition">
                                        View 360
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(method_exists($clients, 'hasPages') && $clients->hasPages())
                <div class="p-4 border-t border-slate-800">
                    {{ $clients->links() }}
                </div>
            @endif
        @endif
    </div>

</div>

<!-- Modal: Add New Client -->
<div id="addClientModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-[#111827] border border-slate-800 rounded-2xl w-full max-w-2xl p-6 sm:p-8 shadow-2xl relative my-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-5">
            <div>
                <h3 class="text-lg font-bold text-white flex items-center">
                    <i class="fa-solid fa-user-plus text-teal-400 mr-2 text-base"></i> Add New Client Portfolio
                </h3>
                <p class="text-xs text-slate-400">Enter client's legal entity and tax compliance information.</p>
            </div>
            <button onclick="document.getElementById('addClientModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl">&times;</button>
        </div>

        <form action="{{ route('ca.clients.store') }}" method="POST" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Client Legal Name *</label>
                    <input type="text" name="client_name" required placeholder="e.g. Apex Global Tech Pvt Ltd"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Trade Name (Optional)</label>
                    <input type="text" name="trade_name" placeholder="e.g. Apex Tech"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">GSTIN (15 Digits)</label>
                    <input type="text" id="modal_gstin" name="gstin" maxlength="15" placeholder="27AAAAA0000A1Z5" oninput="extractPanFromGstin(this.value)"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">PAN Number (10 Digits)</label>
                    <input type="text" id="modal_pan" name="pan_number" maxlength="10" placeholder="AAAAA0000A"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Constitution of Business *</label>
                    <select name="business_type" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-slate-200">
                        <option value="proprietorship">Sole Proprietorship</option>
                        <option value="partnership">Partnership Firm</option>
                        <option value="llp">Limited Liability Partnership (LLP)</option>
                        <option value="pvt_ltd">Private Limited Company</option>
                        <option value="public_ltd">Public Limited Company</option>
                        <option value="individual">Individual / Salaried</option>
                        <option value="trust">Trust / NGO</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Annual Turnover (₹)</label>
                    <input type="number" step="0.01" name="annual_turnover" placeholder="0.00"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Contact Person</label>
                    <input type="text" name="contact_person" placeholder="Director / Accounts Head"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Mobile / WhatsApp</label>
                    <input type="text" name="phone" placeholder="9820000000"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Email</label>
                    <input type="email" name="email" placeholder="client@domain.com"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">City</label>
                    <input type="text" name="city" placeholder="Mumbai / Delhi / Bengaluru"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">GST Return Frequency *</label>
                    <select name="filing_frequency" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-slate-200">
                        <option value="monthly">Monthly (Regular)</option>
                        <option value="quarterly">Quarterly (QRMP Scheme)</option>
                        <option value="yearly">Yearly (Composition / GSTR-4)</option>
                    </select>
                </div>

                <div class="flex items-center pt-5">
                    <label class="flex items-center text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" name="tax_audit_required" value="1" class="w-4 h-4 rounded bg-[#0b0f19] border-slate-700 text-teal-500 focus:ring-teal-500">
                        <span class="ml-2">Tax Audit Applicable (Section 44AB)</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Special Notes / Engagement Instructions</label>
                <textarea name="notes" rows="2" placeholder="e.g. Export client with LUT, verify inverted duty refund..."
                    class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white"></textarea>
            </div>

            <div class="pt-4 border-t border-slate-800 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('addClientModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-400 hover:text-white bg-slate-800 transition">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-teal-600 hover:bg-teal-500 shadow-lg shadow-teal-500/20 transition">
                    Save Client Portfolio
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function extractPanFromGstin(gstin) {
        if (gstin && gstin.length >= 12) {
            const pan = gstin.substring(2, 12).toUpperCase();
            document.getElementById('modal_pan').value = pan;
        }
    }
</script>
@endsection
