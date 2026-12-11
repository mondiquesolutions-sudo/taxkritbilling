@extends('ca.layout')

@section('title', $client->client_name . ' | Client 360')

@section('content')
<div class="space-y-6">

    <!-- Breadcrumb & Back -->
    <div class="flex items-center justify-between">
        <a href="{{ route('ca.clients.index') }}" class="text-xs text-slate-400 hover:text-white flex items-center transition">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Back to All Clients
        </a>

        <div class="flex items-center space-x-2">
            <button onclick="document.getElementById('editClientModal').classList.remove('hidden')" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                <i class="fa-solid fa-pen-to-square mr-1 text-teal-400"></i> Edit Client
            </button>
            <form action="{{ route('ca.clients.destroy', $client->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this client?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 transition">
                    <i class="fa-solid fa-trash-can mr-1"></i> Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Client Header Card -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center space-x-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase bg-teal-500/10 text-teal-300 border border-teal-500/30">
                        {{ strtoupper($client->business_type) }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $client->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'bg-slate-800 text-slate-400' }}">
                        {{ $client->status }}
                    </span>
                    @if($client->tax_audit_required)
                        <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500/10 text-amber-400 border border-amber-500/30">
                            Sec 44AB Audit
                        </span>
                    @endif
                </div>
                <h1 class="text-2xl font-black text-white tracking-tight">{{ $client->client_name }}</h1>
                @if($client->trade_name)
                    <p class="text-xs text-slate-400">Trade: <strong class="text-slate-300">{{ $client->trade_name }}</strong></p>
                @endif
            </div>

            <div class="flex items-center space-x-3">
                <a href="{{ route('ca.analyser.index') }}?client_id={{ $client->id }}" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 shadow-lg shadow-teal-500/20 transition flex items-center space-x-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                    <span>Analyze Document for Client</span>
                </a>
            </div>
        </div>

        <!-- Meta Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6 pt-6 border-t border-slate-800 text-xs">
            <div>
                <div class="text-[11px] text-slate-400">GSTIN</div>
                <div class="font-mono font-bold text-teal-300 text-sm mt-0.5">{{ $client->gstin ?: 'Not Registered' }}</div>
            </div>
            <div>
                <div class="text-[11px] text-slate-400">PAN Number</div>
                <div class="font-mono font-bold text-slate-200 text-sm mt-0.5">{{ $client->pan_from_gstin ?: '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] text-slate-400">Annual Turnover</div>
                <div class="font-bold text-emerald-400 text-sm mt-0.5">{{ $client->formatted_turnover }}</div>
            </div>
            <div>
                <div class="text-[11px] text-slate-400">State / Region</div>
                <div class="font-bold text-slate-200 text-sm mt-0.5">{{ $client->state_name ?: ($client->city ?: 'India') }}</div>
            </div>
        </div>
    </div>

    <!-- Quick Status Update Card -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
        <h2 class="text-sm font-bold text-white mb-4 flex items-center">
            <i class="fa-solid fa-sliders text-teal-400 mr-2"></i> Current Return Filing Status
        </h2>

        <form action="{{ route('ca.clients.update', $client->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="client_name" value="{{ $client->client_name }}">
            <input type="hidden" name="trade_name" value="{{ $client->trade_name }}">
            <input type="hidden" name="contact_person" value="{{ $client->contact_person }}">
            <input type="hidden" name="email" value="{{ $client->email }}">
            <input type="hidden" name="phone" value="{{ $client->phone }}">
            <input type="hidden" name="gstin" value="{{ $client->gstin }}">
            <input type="hidden" name="pan_number" value="{{ $client->pan_number }}">
            <input type="hidden" name="business_type" value="{{ $client->business_type }}">
            <input type="hidden" name="annual_turnover" value="{{ $client->annual_turnover }}">
            <input type="hidden" name="tax_audit_required" value="{{ $client->tax_audit_required ? 1 : 0 }}">
            <input type="hidden" name="notes" value="{{ $client->notes }}">

            <div>
                <label class="block text-[11px] font-semibold text-slate-400 mb-1">GSTR-1 Status</label>
                <select name="gstr1_status" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="pending" {{ $client->gstr1_status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="filed" {{ $client->gstr1_status === 'filed' ? 'selected' : '' }}>Filed</option>
                    <option value="overdue" {{ $client->gstr1_status === 'overdue' ? 'selected' : '' }}>Overdue</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-400 mb-1">GSTR-3B Status</label>
                <select name="gstr3b_status" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="pending" {{ $client->gstr3b_status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="filed" {{ $client->gstr3b_status === 'filed' ? 'selected' : '' }}>Filed</option>
                    <option value="overdue" {{ $client->gstr3b_status === 'overdue' ? 'selected' : '' }}>Overdue</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-400 mb-1">Filing Frequency</label>
                <select name="filing_frequency" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="monthly" {{ $client->filing_frequency === 'monthly' ? 'selected' : '' }}>Monthly</option>
                    <option value="quarterly" {{ $client->filing_frequency === 'quarterly' ? 'selected' : '' }}>Quarterly (QRMP)</option>
                    <option value="yearly" {{ $client->filing_frequency === 'yearly' ? 'selected' : '' }}>Yearly</option>
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit" class="w-full py-2 px-4 rounded-xl text-xs font-bold text-white bg-slate-800 hover:bg-slate-700 border border-slate-700 transition">
                    Update Filing Status
                </button>
            </div>
        </form>
    </div>

    <!-- Client Document Vault -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 shadow-xl">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
            <div>
                <h2 class="text-base font-bold text-white flex items-center">
                    <i class="fa-solid fa-folder-open text-teal-400 mr-2 text-sm"></i> Client Document & Audit Vault
                </h2>
                <p class="text-xs text-slate-400">All invoices, vouchers, and statements analyzed for this client.</p>
            </div>
            <a href="{{ route('ca.analyser.index') }}?client_id={{ $client->id }}" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-teal-600 hover:bg-teal-500 text-white transition">
                + Upload Document
            </a>
        </div>

        @if($client->documents->isEmpty())
            <div class="text-center py-10">
                <div class="w-12 h-12 mx-auto rounded-xl bg-slate-800 text-slate-400 flex items-center justify-center text-xl mb-2">
                    <i class="fa-regular fa-folder"></i>
                </div>
                <p class="text-xs text-slate-400">No documents processed for this client yet.</p>
            </div>
        @else
            <div class="divide-y divide-slate-800">
                @foreach($client->documents as $doc)
                    @php $ext = $doc->extracted_data ?? []; @endphp
                    <div class="py-3 flex items-center justify-between hover:bg-slate-800/20 px-2 rounded-lg transition">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-slate-800 flex items-center justify-center text-xs text-slate-300">
                                <i class="fa-solid fa-file-lines text-teal-400"></i>
                            </div>
                            <div>
                                <a href="{{ route('ca.analyser.show', $doc->id) }}" class="font-bold text-xs text-white hover:text-teal-400 transition">
                                    {{ $doc->document_name }}
                                </a>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    Inv: <span class="font-mono text-slate-300">{{ $ext['invoice_no'] ?? 'N/A' }}</span> &bull;
                                    Total: <strong class="text-emerald-400">₹{{ number_format($ext['total_amount'] ?? 0, 2) }}</strong> &bull;
                                    {{ $doc->created_at->format('d M Y, h:i A') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $doc->risk_badge_class }}">
                                {{ $doc->risk_level }}
                            </span>
                            <a href="{{ route('ca.analyser.show', $doc->id) }}" class="p-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs">
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>

<!-- Modal: Edit Client -->
<div id="editClientModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-[#111827] border border-slate-800 rounded-2xl w-full max-w-2xl p-6 sm:p-8 shadow-2xl relative my-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-5">
            <h3 class="text-lg font-bold text-white">Edit Client Portfolio</h3>
            <button onclick="document.getElementById('editClientModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-xl">&times;</button>
        </div>

        <form action="{{ route('ca.clients.update', $client->id) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Client Legal Name *</label>
                    <input type="text" name="client_name" value="{{ $client->client_name }}" required
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Trade Name</label>
                    <input type="text" name="trade_name" value="{{ $client->trade_name }}"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">GSTIN</label>
                    <input type="text" name="gstin" value="{{ $client->gstin }}" maxlength="15"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">PAN Number</label>
                    <input type="text" name="pan_number" value="{{ $client->pan_number }}" maxlength="10"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Business Type</label>
                    <select name="business_type" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-slate-200">
                        <option value="proprietorship" {{ $client->business_type === 'proprietorship' ? 'selected' : '' }}>Sole Proprietorship</option>
                        <option value="partnership" {{ $client->business_type === 'partnership' ? 'selected' : '' }}>Partnership Firm</option>
                        <option value="llp" {{ $client->business_type === 'llp' ? 'selected' : '' }}>LLP</option>
                        <option value="pvt_ltd" {{ $client->business_type === 'pvt_ltd' ? 'selected' : '' }}>Private Limited Company</option>
                        <option value="individual" {{ $client->business_type === 'individual' ? 'selected' : '' }}>Individual</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Annual Turnover (₹)</label>
                    <input type="number" step="0.01" name="annual_turnover" value="{{ $client->annual_turnover }}"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Contact Person</label>
                    <input type="text" name="contact_person" value="{{ $client->contact_person }}"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ $client->phone }}"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Email</label>
                    <input type="email" name="email" value="{{ $client->email }}"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Status</label>
                    <select name="status" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2 text-xs text-slate-200">
                        <option value="active" {{ $client->status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="on_hold" {{ $client->status === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                        <option value="inactive" {{ $client->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <input type="hidden" name="filing_frequency" value="{{ $client->filing_frequency }}">
            <input type="hidden" name="gstr1_status" value="{{ $client->gstr1_status }}">
            <input type="hidden" name="gstr3b_status" value="{{ $client->gstr3b_status }}">

            <div class="pt-4 border-t border-slate-800 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('editClientModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-400 bg-slate-800">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 rounded-xl text-xs font-bold text-white bg-teal-600 hover:bg-teal-500">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
