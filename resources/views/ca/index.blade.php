@extends('layouts.app')
@section('title', 'CA & Tax Professional Access — TaxKrit GST ERP')

@section('content')
<div class="space-y-6" x-data="{ showGrantModal: false }">

    {{-- Header Banner --}}
    <div class="rounded-2xl overflow-hidden shadow-sm" style="background: linear-gradient(120deg, #1e3a8a 0%, #0d9488 100%);">
        <div class="px-7 py-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-widest text-teal-200 mb-1">Chartered Accountant & Tax Professional Portal</div>
                <h1 class="text-2xl font-black text-white">CA & Auditor Access Management</h1>
                <p class="text-teal-100 text-sm mt-1">
                    <i class="fa-solid fa-user-tie mr-1.5"></i>
                    Grant your Chartered Accountant, Tax Consultant or Auditor secure read/write access for GST Returns, P&L, Audit & Ledgers.
                </p>
            </div>
            <button @click="showGrantModal = true" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl shadow transition">
                <i class="fa-solid fa-user-shield mr-1.5"></i> Grant CA Access
            </button>
        </div>
    </div>

    {{-- CA Explanation Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg mb-3">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Direct GST 1, 2, 3B Filing</h3>
            <p class="text-xs text-slate-500">Your CA can export official JSON return files, reconcile 2B vs Purchase Bills, and file directly without sharing master passwords.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-lg mb-3">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Ledger & Audit Trail</h3>
            <p class="text-xs text-slate-500">Full party ledgers, aging analysis, and audit-ready reports including balance sheets, trial balance, and debit/credit notes.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg mb-3">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Role-Based Security</h3>
            <p class="text-xs text-slate-500">Strictly controlled privileges. Revoke access anytime with one click when the annual audit or filing season concludes.</p>
        </div>
    </div>

    {{-- CA Users Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-teal-600"></i> Authorized CAs & Auditors
            </h3>
            <span class="text-xs text-slate-400">{{ count($caList) }} active CA accounts</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">CA / Auditor Name</th>
                        <th class="px-4 py-3">Email Address</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3">Access Level</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3">Granted On</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($caList as $ca)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-user-tie text-teal-600"></i> {{ $ca->name }}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600 font-mono">{{ $ca->email }}</td>
                        <td class="px-4 py-3 text-xs font-mono">{{ $ca->mobile ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800">
                                Full GST & Accounting
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $ca->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $ca->status ?? 'active' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $ca->created_at->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <form action="{{ route('ca.destroy', $ca->id) }}" method="POST" class="inline" onsubmit="return confirm('Revoke CA access for {{ $ca->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-lg text-xs font-semibold hover:bg-rose-100 inline-flex items-center gap-1">
                                    <i class="fa-solid fa-ban"></i> Revoke Access
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-slate-400">
                            <i class="fa-solid fa-user-slash text-3xl mb-2 block text-slate-300"></i>
                            No CA or Auditor currently authorized. <button @click="showGrantModal = true" class="text-teal-600 font-semibold hover:underline">Grant access to your CA</button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Grant CA Access Modal --}}
    <div x-show="showGrantModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" @keydown.escape.window="showGrantModal = false">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl" @click.away="showGrantModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-user-shield text-emerald-600"></i> Grant Chartered Accountant Access
                </h3>
                <button @click="showGrantModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('ca.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">CA / Auditor Full Name *</label>
                    <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2 text-xs" placeholder="e.g. CA Ramesh Sharma & Associates">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Official Email *</label>
                        <input type="email" name="email" required class="w-full border rounded-lg px-3 py-2 text-xs" placeholder="ca@taxfirm.com">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Mobile / WhatsApp</label>
                        <input type="text" name="mobile" class="w-full border rounded-lg px-3 py-2 text-xs" placeholder="9876543210">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">ICAI Reg. No (Optional)</label>
                        <input type="text" name="icai_reg_no" class="w-full border rounded-lg px-3 py-2 text-xs font-mono" placeholder="M.No. 123456">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Firm Name (Optional)</label>
                        <input type="text" name="ca_firm_name" class="w-full border rounded-lg px-3 py-2 text-xs" placeholder="Sharma & Co.">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Access Level *</label>
                    <select name="access_level" required class="w-full border rounded-lg px-3 py-2 text-xs">
                        <option value="full_reports">Full GST Reports, P&L, Balance Sheet & Ledgers (Recommended)</option>
                        <option value="gst_reports_only">GST 1, 2, 3B Returns & ITC Reconciliation Only</option>
                        <option value="full_erp">Full ERP Read & Financial Vouchers</option>
                    </select>
                </div>
                <div class="bg-teal-50 border border-teal-200 rounded-xl p-3 text-xs text-teal-800">
                    <i class="fa-solid fa-key mr-1"></i> A secure CA login will be generated with default password <strong class="font-mono">TaxKrit@CA123</strong>.
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" @click="showGrantModal = false" class="px-4 py-2 border rounded-lg text-xs font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-xs">
                        <i class="fa-solid fa-shield-check mr-1"></i> Authorize CA Account
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
