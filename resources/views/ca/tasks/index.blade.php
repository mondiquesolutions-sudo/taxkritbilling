@extends('ca.layout')

@section('title', 'Article Workflow & ICAI UDIN Register | TaxKrit CA Portal')

@section('content')
<div class="space-y-6">

    <!-- Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-violet-500/10 text-violet-300 border border-violet-500/30">
                    Practice Management & Statutory Assurance
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1 flex items-center">
                <i class="fa-solid fa-list-check text-violet-400 mr-2.5 text-lg"></i> Article Assistant Workflow & ICAI UDIN Register
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Track compliance tasks delegated to Article Assistants and maintain an immutable register of ICAI UDINs generated for client attestations.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="document.getElementById('newTaskModal').classList.remove('hidden')" class="px-4 py-2 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 shadow-lg shadow-violet-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Assign Task to Article</span>
            </button>
            <button onclick="document.getElementById('newUdinModal').classList.remove('hidden')" class="px-4 py-2 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 shadow-lg shadow-emerald-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-fingerprint text-xs"></i>
                <span>Log New UDIN</span>
            </button>
        </div>
    </div>

    <!-- Quick Stats Overview -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Active Tasks</div>
            <div class="text-2xl font-black text-white mt-1">{{ $tasks->whereIn('status', ['todo', 'in_progress', 'review'])->count() }}</div>
            <div class="text-[10px] text-violet-400 mt-1"><i class="fa-solid fa-clock"></i> In Article Pipeline</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Under Review</div>
            <div class="text-2xl font-black text-amber-400 mt-1">{{ $tasks->where('status', 'review')->count() }}</div>
            <div class="text-[10px] text-slate-400 mt-1"><i class="fa-solid fa-eye"></i> Pending Partner Sign-off</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Completed Tasks</div>
            <div class="text-2xl font-black text-emerald-400 mt-1">{{ $tasks->where('status', 'done')->count() }}</div>
            <div class="text-[10px] text-emerald-400 mt-1"><i class="fa-solid fa-check-circle"></i> Successfully Filed</div>
        </div>

        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-4 shadow-md">
            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Registered UDINs</div>
            <div class="text-2xl font-black text-indigo-400 mt-1">{{ $udins->count() }}</div>
            <div class="text-[10px] text-indigo-400 mt-1"><i class="fa-solid fa-certificate"></i> ICAI Compliant</div>
        </div>
    </div>

    <!-- Section Tabs -->
    <div class="border-b border-slate-800">
        <nav class="flex space-x-6">
            <button onclick="switchTab('tasks')" id="tabBtnTasks" class="pb-3 text-xs font-bold border-b-2 border-violet-500 text-white flex items-center space-x-2">
                <i class="fa-solid fa-bars-progress text-violet-400"></i>
                <span>Article Task Pipeline</span>
            </button>
            <button onclick="switchTab('udins')" id="tabBtnUdins" class="pb-3 text-xs font-semibold text-slate-400 hover:text-white border-b-2 border-transparent flex items-center space-x-2 transition">
                <i class="fa-solid fa-fingerprint text-emerald-400"></i>
                <span>ICAI UDIN Register</span>
            </button>
        </nav>
    </div>

    <!-- 1. Tasks Tab Content -->
    <div id="tabContentTasks" class="space-y-4">
        @if($tasks->isEmpty())
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-8 text-center">
            <div class="w-12 h-12 rounded-2xl bg-violet-500/10 text-violet-400 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>
            <h4 class="text-sm font-bold text-white">No Compliance Tasks Yet</h4>
            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                Delegate GST return filing, bank reconciliation, CMA drafting, or tax audit clauses to your Article Assistants.
            </p>
            <button onclick="document.getElementById('newTaskModal').classList.remove('hidden')" class="mt-4 px-4 py-2 rounded-xl text-xs font-bold text-white bg-violet-600 hover:bg-violet-500 transition">
                <i class="fa-solid fa-plus mr-1"></i> Create First Task
            </button>
        </div>
        @else
        <div class="bg-[#111827] border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Task Details</th>
                            <th class="py-3 px-4">Client</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">Priority</th>
                            <th class="py-3 px-4">Assigned Article</th>
                            <th class="py-3 px-4">Due Date</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-medium">
                        @foreach($tasks as $t)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 px-4">
                                <div class="font-bold text-white">{{ $t->title }}</div>
                                @if($t->description)
                                    <div class="text-[11px] text-slate-400 truncate max-w-xs">{{ $t->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-200">
                                {{ $t->client ? $t->client->client_name : 'General Task' }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $t->category }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                @if($t->priority === 'urgent')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/40">Urgent</span>
                                @elseif($t->priority === 'high')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/40">High</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400">{{ ucfirst($t->priority) }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-violet-300 font-semibold">
                                <i class="fa-solid fa-user-graduate mr-1 text-[10px]"></i> {{ $t->assigned_to ?: 'Unassigned' }}
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                {{ $t->due_date ? date('d M Y', strtotime($t->due_date)) : 'No deadline' }}
                            </td>
                            <td class="py-3 px-4">
                                <form action="{{ route('ca.tasks.update', $t->id) }}" method="POST">
                                    @csrf
                                    <select name="status" onchange="this.form.submit()" class="bg-[#0b0f19] border border-slate-700 text-[11px] rounded-lg px-2 py-1 text-slate-200">
                                        <option value="todo" {{ $t->status === 'todo' ? 'selected' : '' }}>To Do</option>
                                        <option value="in_progress" {{ $t->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                        <option value="review" {{ $t->status === 'review' ? 'selected' : '' }}>Under Review</option>
                                        <option value="done" {{ $t->status === 'done' ? 'selected' : '' }}>Completed</option>
                                    </select>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <button onclick="alert('Task notes: {{ addslashes($t->description) }}')" class="px-2.5 py-1 text-slate-400 hover:text-white bg-slate-800 hover:bg-slate-700 rounded-lg transition">
                                    <i class="fa-solid fa-notes-medical"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- 2. UDIN Register Tab Content -->
    <div id="tabContentUdins" class="space-y-4 hidden">
        @if($udins->isEmpty())
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-8 text-center">
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa-solid fa-fingerprint"></i>
            </div>
            <h4 class="text-sm font-bold text-white">No UDINs Registered Yet</h4>
            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                Log every 18-digit Unique Document Identification Number generated on the ICAI portal to maintain full statutory audit compliance.
            </p>
            <button onclick="document.getElementById('newUdinModal').classList.remove('hidden')" class="mt-4 px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 transition">
                <i class="fa-solid fa-plus mr-1"></i> Register First UDIN
            </button>
        </div>
        @else
        <div class="bg-[#111827] border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-[#0b0f19] text-slate-400 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">UDIN Number</th>
                            <th class="py-3 px-4">Document / Certification</th>
                            <th class="py-3 px-4">Client Name</th>
                            <th class="py-3 px-4">Signing Partner</th>
                            <th class="py-3 px-4">Generated Date</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Verification</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-medium">
                        @foreach($udins as $u)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 px-4 font-mono font-bold text-emerald-400">
                                {{ $u->udin_number }}
                            </td>
                            <td class="py-3 px-4 text-white font-semibold">
                                <div>{{ $u->document_type }}</div>
                                @if($u->document_description)
                                    <div class="text-[11px] text-slate-400 font-normal">{{ $u->document_description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-200">
                                {{ $u->client ? $u->client->client_name : 'General Client' }}
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                {{ $u->partner_name ?: $user->name }}
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                {{ date('d M Y', strtotime($u->generated_date)) }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                    {{ ucfirst($u->status) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="https://udin.icai.org" target="_blank" class="px-2.5 py-1 text-xs text-slate-400 hover:text-white bg-slate-800 hover:bg-slate-700 rounded-lg transition inline-flex items-center space-x-1">
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                    <span>Verify</span>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

</div>

<!-- Modal: Assign New Task -->
<div id="newTaskModal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#111827] border border-slate-800 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="text-base font-bold text-white flex items-center">
                <i class="fa-solid fa-plus-circle text-violet-400 mr-2"></i> Assign Task to Article Assistant
            </h3>
            <button onclick="document.getElementById('newTaskModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('ca.tasks.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Task Title *</label>
                <input type="text" name="title" required placeholder="e.g. GSTR-3B Filing for October 2026" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-violet-500 rounded-xl px-3 py-2 text-xs text-white">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Client</label>
                    <select name="ca_client_id" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="">-- General Practice Task --</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->client_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Category *</label>
                    <select name="category" required class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="GST Filing">GST Filing</option>
                        <option value="Tax Audit">Tax Audit 44AB</option>
                        <option value="CMA Bank Loan">CMA Bank Loan Report</option>
                        <option value="Income Tax">Income Tax Return</option>
                        <option value="TDS Return">TDS / 26Q Filing</option>
                        <option value="ROC Compliance">ROC / MCA Filing</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Priority *</label>
                    <select name="priority" required class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="urgent">Urgent (Due Today/Tomorrow)</option>
                        <option value="high">High</option>
                        <option value="medium" selected>Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Assigned Article / Staff</label>
                    <input type="text" name="assigned_to" placeholder="e.g. Rahul Sharma" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-violet-500 rounded-xl px-3 py-2 text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Due Date</label>
                <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+7 days')) }}" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Task Instructions / Scope</label>
                <textarea name="description" rows="2" placeholder="Specific notes, ledger checks, or missing invoices to verify..." class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white"></textarea>
            </div>

            <div class="flex items-center justify-end space-x-3 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('newTaskModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs text-slate-400 hover:text-white bg-slate-800 transition">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 transition">
                    Assign Task
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Log New UDIN -->
<div id="newUdinModal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#111827] border border-slate-800 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="text-base font-bold text-white flex items-center">
                <i class="fa-solid fa-fingerprint text-emerald-400 mr-2"></i> Register ICAI UDIN
            </h3>
            <button onclick="document.getElementById('newUdinModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('ca.tasks.udin') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">18-Digit UDIN Number *</label>
                <input type="text" name="udin_number" required maxlength="18" placeholder="e.g. 26123456AAAAAA1234" class="w-full bg-[#0b0f19] border border-slate-700 focus:border-emerald-500 rounded-xl px-3 py-2 text-xs text-white font-mono uppercase">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Document Type *</label>
                    <select name="document_type" required class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="Tax Audit Report (Form 3CA/3CB-3CD)">Tax Audit Report (3CA/3CB-3CD)</option>
                        <option value="Statutory Company Audit Report">Statutory Company Audit Report</option>
                        <option value="Turnover / Net Worth Certificate">Turnover / Net Worth Certificate</option>
                        <option value="CMA Bank Loan Attestation">CMA Bank Loan Attestation</option>
                        <option value="GST Audit / Annual Reconciliation">GST Audit / Reconciliation</option>
                        <option value="Other Certification">Other Certification</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Date of Signing *</label>
                    <input type="date" name="generated_date" value="{{ date('Y-m-d') }}" required class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Client</label>
                <select name="ca_client_id" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="">-- Select Client --</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->client_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Document Description / Scope</label>
                <input type="text" name="document_description" placeholder="e.g. Form 3CD for FY 2025-26 under Section 44AB" class="w-full bg-[#0b0f19] border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
            </div>

            <div class="flex items-center justify-end space-x-3 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('newUdinModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs text-slate-400 hover:text-white bg-slate-800 transition">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 transition">
                    Register UDIN
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function switchTab(tab) {
    const tasksContent = document.getElementById('tabContentTasks');
    const udinsContent = document.getElementById('tabContentUdins');
    const tabBtnTasks = document.getElementById('tabBtnTasks');
    const tabBtnUdins = document.getElementById('tabBtnUdins');

    if (tab === 'tasks') {
        tasksContent.classList.remove('hidden');
        udinsContent.classList.add('hidden');
        tabBtnTasks.className = 'pb-3 text-xs font-bold border-b-2 border-violet-500 text-white flex items-center space-x-2';
        tabBtnUdins.className = 'pb-3 text-xs font-semibold text-slate-400 hover:text-white border-b-2 border-transparent flex items-center space-x-2 transition';
    } else {
        tasksContent.classList.add('hidden');
        udinsContent.classList.remove('hidden');
        tabBtnTasks.className = 'pb-3 text-xs font-semibold text-slate-400 hover:text-white border-b-2 border-transparent flex items-center space-x-2 transition';
        tabBtnUdins.className = 'pb-3 text-xs font-bold border-b-2 border-emerald-500 text-white flex items-center space-x-2';
    }
}
</script>
@endsection
