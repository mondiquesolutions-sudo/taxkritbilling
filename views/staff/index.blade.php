@extends('layouts.app')
@section('title', 'Staff Management — TaxKrit GST ERP')

@section('content')
<div class="space-y-6" x-data="{ showCreateModal: false, showEditModal: false, editUser: {} }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900"><i class="fa-solid fa-users text-violet-600 mr-2"></i>Staff Management</h2>
            <p class="text-sm text-slate-500">Manage your business employees, managers, and accountant access.</p>
        </div>
        <button @click="showCreateModal = true" class="px-4 py-2.5 bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold rounded-xl shadow-sm">
            <i class="fa-solid fa-user-plus mr-1.5"></i> Add New Staff Member
        </button>
    </div>

    {{-- Staff Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">Name & Email</th>
                        <th class="px-4 py-3">Mobile</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3">Salary</th>
                        <th class="px-4 py-3">Joined</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($staffList as $member)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900">{{ $member->name }}</div>
                            <div class="text-xs text-slate-500">{{ $member->email }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $member->mobile ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $member->role === 'manager' ? 'bg-amber-100 text-amber-800' : ($member->role === 'ca' ? 'bg-teal-100 text-teal-800' : 'bg-violet-100 text-violet-800') }}">
                                {{ $member->role }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $member->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $member->status ?? 'active' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $member->salary ? '₹' . number_format($member->salary, 0) : '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $member->joining_date ? \Carbon\Carbon::parse($member->joining_date)->format('d M Y') : $member->created_at->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <button @click="editUser = {{ json_encode($member->only(['id','name','mobile','role','status','salary'])) }}; showEditModal = true"
                                    class="px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg text-xs font-semibold hover:bg-amber-100 inline-flex items-center gap-1">
                                <i class="fa-solid fa-pen-to-square"></i> Edit
                            </button>
                            <form action="{{ route('staff.destroy', $member->id) }}" method="POST" class="inline" onsubmit="return confirm('Deactivate {{ $member->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-lg text-xs font-semibold hover:bg-rose-100 inline-flex items-center gap-1">
                                    <i class="fa-solid fa-user-slash"></i> Deactivate
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-slate-400">
                            <i class="fa-solid fa-user-plus text-3xl mb-2 block text-slate-300"></i>
                            No staff members added yet. <button @click="showCreateModal = true" class="text-violet-600 font-semibold hover:underline">Add your first team member</button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Create Staff Modal --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" @keydown.escape.window="showCreateModal = false">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl" @click.away="showCreateModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900"><i class="fa-solid fa-user-plus text-violet-600 mr-2"></i>Add New Staff Member</h3>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('staff.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name *</label>
                        <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2" placeholder="Employee name">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email *</label>
                        <input type="email" name="email" required class="w-full border rounded-lg px-3 py-2" placeholder="email@company.com">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Mobile</label>
                        <input type="text" name="mobile" class="w-full border rounded-lg px-3 py-2" placeholder="9876543210">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Role *</label>
                        <select name="role" required class="w-full border rounded-lg px-3 py-2">
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                            <option value="ca">CA / Accountant</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status *</label>
                        <select name="status" required class="w-full border rounded-lg px-3 py-2">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Joining Date</label>
                        <input type="date" name="joining_date" class="w-full border rounded-lg px-3 py-2" value="{{ date('Y-m-d') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Monthly Salary (₹)</label>
                        <input type="number" step="1" name="salary" class="w-full border rounded-lg px-3 py-2 font-mono" placeholder="0">
                    </div>
                </div>
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-800">
                    <i class="fa-solid fa-key mr-1"></i> Default login password: <strong class="font-mono">TaxKrit@123</strong> — staff can change it after first login.
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 border rounded-lg text-xs font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-violet-600 hover:bg-violet-700 text-white font-bold rounded-lg text-xs">
                        <i class="fa-solid fa-user-plus mr-1"></i> Create Staff Account
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Staff Modal --}}
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" @keydown.escape.window="showEditModal = false">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl" @click.away="showEditModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900"><i class="fa-solid fa-pen-to-square text-amber-600 mr-2"></i>Edit Staff Member</h3>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="'/staff/' + editUser.id" method="POST" class="space-y-3 text-sm">
                @csrf @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name *</label>
                        <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2" x-model="editUser.name">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Mobile</label>
                        <input type="text" name="mobile" class="w-full border rounded-lg px-3 py-2" x-model="editUser.mobile">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Role *</label>
                        <select name="role" required class="w-full border rounded-lg px-3 py-2" x-model="editUser.role">
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                            <option value="ca">CA / Accountant</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status *</label>
                        <select name="status" required class="w-full border rounded-lg px-3 py-2" x-model="editUser.status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Monthly Salary (₹)</label>
                        <input type="number" step="1" name="salary" class="w-full border rounded-lg px-3 py-2 font-mono" x-model="editUser.salary">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 border rounded-lg text-xs font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> Update Staff
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
