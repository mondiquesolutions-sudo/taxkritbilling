@extends('layouts.app')
@section('title', 'Multi-Branch GSTINs & Business Staff User Creation')

@section('content')
<div class="space-y-8" x-data="{
    showBranchModal: false,
    showEditBranchModal: false,
    showUserModal: false,
    gstinInput: '',
    branchName: '',
    stateCode: '27',
    city: '',
    pincode: '',
    address: '',
    editBranch: {
        id: '',
        branch_name: '',
        branch_code: '',
        gstin: '',
        state_code: '27',
        invoice_prefix: '',
        address_line1: '',
        city: '',
        pincode: '',
        fssai_license: '',
        is_head_office: false
    },
    openEditBranch(b) {
        this.editBranch = {
            id: b.id,
            branch_name: b.branch_name || '',
            branch_code: b.branch_code || '',
            gstin: b.gstin || '',
            state_code: b.state_code || '27',
            invoice_prefix: b.invoice_prefix || '',
            address_line1: b.address_line1 || '',
            city: b.city || '',
            pincode: b.pincode || '',
            fssai_license: b.fssai_license || '',
            is_head_office: !!b.is_head_office
        };
        this.showEditBranchModal = true;
    },
    syncStateFromGstin() {
        if (this.gstinInput.length >= 2) {
            this.stateCode = this.gstinInput.substring(0, 2);
        }
    }
}">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Multi-Branch GSTINs & Business User Creation</h1>
            <p class="text-sm text-slate-500">Manage state-wise / vertical-wise Branch GSTINs and create Business Users (Accountants, Sales, Inventory Staff) mapped to specific GSTIN branches.</p>
        </div>
        <div class="flex gap-2">
            <button @click="showBranchModal = true" class="px-4 py-2.5 bg-white border border-slate-300 text-slate-800 text-xs font-bold rounded-xl hover:bg-slate-50">
                <i class="fa-solid fa-code-branch mr-1.5 text-indigo-600"></i> + Add Branch GSTIN
            </button>
            <button @click="showUserModal = true" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-user-shield mr-1.5"></i> + Create Business User
            </button>
        </div>
    </div>

    <!-- Section 1: Multi-Branch GSTIN Directory -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-slate-800"><i class="fa-solid fa-building-flag text-indigo-600 mr-2"></i>1. Registered Multi-Branch GSTIN Locations ({{ $branches->count() }})</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-6">
            @foreach($branches as $b)
                <div class="p-4 rounded-xl border {{ $b->is_head_office ? 'border-indigo-300 bg-indigo-50/30' : 'border-slate-200' }} flex flex-col justify-between space-y-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $b->branch_name }}</span>
                                @if($b->is_head_office)
                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-indigo-600 text-white">Head Office</span>
                                @endif
                            </div>
                            <div class="font-mono text-sm font-black text-indigo-700 mt-1">GSTIN: {{ $b->gstin }}</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">
                            State: {{ $b->state_code }} - {{ $b->state_name }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-600 space-y-0.5">
                        <div><i class="fa-solid fa-location-dot w-4 text-slate-400"></i> {{ $b->address_line1 }}, {{ $b->city }} - {{ $b->pincode }}</div>
                        <div><i class="fa-solid fa-hashtag w-4 text-slate-400"></i> Branch Code: <strong class="font-mono">{{ $b->branch_code }}</strong> | Invoice Prefix: <strong class="font-mono">{{ $b->invoice_prefix }}</strong> | FSSAI: <strong class="font-mono">{{ $b->fssai_license ?: 'N/A' }}</strong></div>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="openEditBranch({{ \Illuminate\Support\Js::from($b) }})"
                                class="px-3 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg text-xs font-semibold hover:bg-amber-100 inline-flex items-center gap-1">
                            <i class="fa-solid fa-pen-to-square"></i> Edit
                        </button>
                        <form action="{{ route('business.branches.destroy', $b->id) }}" method="POST" class="inline"
                              onsubmit="return confirm('Delete branch {{ $b->branch_name }} ({{ $b->gstin }})?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 inline-flex items-center gap-1">
                                <i class="fa-solid fa-trash-can"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Section 2: Business Users & Assigned Multi-Branch GSTIN Matrix -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-slate-800"><i class="fa-solid fa-users-viewfinder text-emerald-600 mr-2"></i>2. Business Users & Multi-Branch GSTIN Access Matrix</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">User Name & Contact</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Default Operating Branch GSTIN</th>
                        <th class="px-4 py-3">Allowed Multi-Branch GSTINs</th>
                        <th class="px-4 py-3">Module Permissions</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">{{ $u->email }} • {{ $u->phone }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ str_replace('_', ' ', $u->role) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs font-bold text-slate-800">
                                {{ $u->defaultBranch?->gstin ?? $business->gstin }}
                                <div class="text-[11px] font-sans font-normal text-slate-500">{{ $u->defaultBranch?->branch_name ?? 'All Branches' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($u->branches as $ub)
                                        <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-slate-100 border border-slate-300 text-slate-800">
                                            {{ $ub->branch_code }} ({{ $ub->gstin }})
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-400">All Business Branches</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ implode(', ', $u->permissions_json ?? ['standard']) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Active</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal 1B: Edit Multi-Branch GSTIN -->
    <div x-show="showEditBranchModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl" @click.away="showEditBranchModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold">Edit Branch GSTIN Location</h3>
                <button type="button" @click="showEditBranchModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="'{{ url('/business/branches') }}/' + editBranch.id" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                @csrf
                @method('PUT')
                <div class="md:col-span-2 bg-indigo-50 p-3 rounded-xl border border-indigo-200">
                    <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">15-Digit Branch GSTIN *</label>
                    <input type="text" name="gstin" x-model="editBranch.gstin" maxlength="15" required class="w-full border rounded-lg px-3 py-2 font-mono uppercase bg-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch / Trade Name *</label>
                    <input type="text" name="branch_name" x-model="editBranch.branch_name" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch Code *</label>
                    <input type="text" name="branch_code" x-model="editBranch.branch_code" required class="w-full border rounded-lg px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST State Code *</label>
                    <select name="state_code" x-model="editBranch.state_code" class="w-full border rounded-lg px-3 py-2">
                        @foreach($states as $code => $name)
                            <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch Invoice Prefix *</label>
                    <input type="text" name="invoice_prefix" x-model="editBranch.invoice_prefix" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch Street Address *</label>
                    <input type="text" name="address_line1" x-model="editBranch.address_line1" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">City *</label>
                    <input type="text" name="city" x-model="editBranch.city" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Pincode *</label>
                    <input type="text" name="pincode" x-model="editBranch.pincode" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch FSSAI License No.</label>
                    <input type="text" name="fssai_license" x-model="editBranch.fssai_license" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div class="flex items-center pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold">
                        <input type="checkbox" name="is_head_office" value="1" x-model="editBranch.is_head_office" class="rounded"> Set as Head Office Branch
                    </label>
                </div>
                <div class="md:col-span-2 flex justify-end gap-3 pt-4 border-t">
                    <button type="button" @click="showEditBranchModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg">Update Branch GSTIN</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 1: Add New Multi-Branch GSTIN -->
    <div x-show="showBranchModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold">Add New Branch GSTIN Location</h3>
                <button @click="showBranchModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('business.branches.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                @csrf
                <div class="md:col-span-2 bg-indigo-50 p-3 rounded-xl border border-indigo-200">
                    <label class="block text-xs font-bold uppercase text-indigo-900 mb-1">15-Digit Branch GSTIN *</label>
                    <input type="text" name="gstin" x-model="gstinInput" @input="syncStateFromGstin()" maxlength="15" required placeholder="e.g. 07AABCS1429B1Z5" class="w-full border rounded-lg px-3 py-2 font-mono uppercase bg-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch / Trade Name *</label>
                    <input type="text" name="branch_name" x-model="branchName" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch Code (e.g. DL-NCR-01) *</label>
                    <input type="text" name="branch_code" required placeholder="DL-NCR-01" class="w-full border rounded-lg px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">GST State Code *</label>
                    <select name="state_code" x-model="stateCode" class="w-full border rounded-lg px-3 py-2">
                        @foreach($states as $code => $name)
                            <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch Invoice Prefix *</label>
                    <input type="text" name="invoice_prefix" value="BR-INV-" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch Street Address *</label>
                    <input type="text" name="address_line1" x-model="address" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">City *</label>
                    <input type="text" name="city" x-model="city" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Pincode *</label>
                    <input type="text" name="pincode" x-model="pincode" required class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Branch FSSAI License No.</label>
                    <input type="text" name="fssai_license" class="w-full border rounded-lg px-3 py-2 font-mono">
                </div>
                <div class="flex items-center pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold">
                        <input type="checkbox" name="is_head_office" value="1">
                        <span>Mark as Primary Head Office GSTIN</span>
                    </label>
                </div>
                <div class="md:col-span-2 flex justify-end gap-3 pt-4 border-t">
                    <button type="button" @click="showBranchModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white font-bold rounded-lg">Save Branch GSTIN</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Create Business User & Assign Multi-Branch GSTINs -->
    <div x-show="showUserModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-lg font-bold">Create Business User & Assign Multi-Branch GSTINs</h3>
                <button @click="showUserModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('business.users.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Staff Full Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Rohit Kulkarni" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Business Role *</label>
                        <select name="role" required class="w-full border rounded-lg px-3 py-2">
                            <option value="accountant">Accountant / CA (GST & Accounts)</option>
                            <option value="sales_executive">Sales Executive (Billing & Quotations)</option>
                            <option value="inventory_manager">Inventory & Purchase Manager</option>
                            <option value="business_admin">Co-Admin (Full Business Access)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Login Email *</label>
                        <input type="email" name="email" required class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Mobile / WhatsApp Number *</label>
                        <input type="text" name="phone" required placeholder="+91 98XXXXXXXX" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Login Password *</label>
                        <input type="password" name="password" value="Staff@123" required class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Default Operating Branch GSTIN *</label>
                        <select name="default_branch_id" required class="w-full border rounded-lg px-3 py-2 font-mono text-xs">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->gstin }} ({{ $b->branch_name }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-2">Allowed Multi-Branch GSTINs for this User *</label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach($branches as $b)
                            <label class="flex items-center gap-2 p-2 bg-white rounded-lg border text-xs cursor-pointer">
                                <input type="checkbox" name="branch_ids[]" value="{{ $b->id }}" checked>
                                <div>
                                    <div class="font-mono font-bold text-indigo-700">{{ $b->gstin }}</div>
                                    <div class="text-slate-600">{{ $b->branch_name }} ({{ $b->state_name }})</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-2">Granular Module Permissions</label>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2 text-xs">
                        @foreach([
                            'invoices.create' => 'Create Sales Invoices',
                            'invoices.view'   => 'View Invoices',
                            'purchases.create'=> 'Record Purchase Bills',
                            'returns.create'  => 'Issue Credit Notes',
                            'gst.view'        => 'View GSTR-1/2/3B',
                            'gst.file'        => 'File GST Returns',
                            'accounting.view' => 'View P&L & Balance Sheet',
                            'inventory.manage'=> 'Manage Stock & Units',
                            'parties.manage'  => 'Manage Clients & Vendors',
                        ] as $permKey => $permLabel)
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="permissions[]" value="{{ $permKey }}" checked>
                                <span>{{ $permLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end pt-2">
                    <div class="flex gap-2">
                        <button type="button" @click="showUserModal = false" class="px-4 py-2 border rounded-lg">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white font-bold rounded-lg">Create Business User</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
