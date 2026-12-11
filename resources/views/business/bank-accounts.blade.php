@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6" x-data="{
    showAddModal: false,
    showEditModal: false,
    editAcc: {
        id: '',
        bank_name: '',
        account_name: '',
        account_type: 'Current Account',
        account_number: '',
        ifsc_code: '',
        swift_code: '',
        branch: '',
        upi_id: '',
        opening_balance: 0,
        notes: '',
        is_default: false
    },
    openEdit(acc) {
        this.editAcc = { ...acc };
        this.showEditModal = true;
    },
    copyToClipboard(text, msg) {
        navigator.clipboard.writeText(text);
        alert(msg || 'Copied to clipboard: ' + text);
    }
}">

    <!-- Page Header & Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white text-2xl shadow-md shadow-emerald-500/20">
                <i class="fa-solid fa-building-columns"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-black text-slate-800 tracking-tight">Business Bank Accounts</h1>
                    <span class="text-xs bg-emerald-100 text-emerald-800 font-bold px-2.5 py-0.5 rounded-full border border-emerald-300">
                        Multi-Bank Master
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Manage multiple separate bank accounts for {{ $business->business_name }}. Creating a new bank account will <strong class="text-emerald-700">never overwrite</strong> your other accounts.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('business.profile') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Business Profile</span>
            </a>
            <button type="button" @click="showAddModal = true" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-md shadow-emerald-600/25 transition inline-flex items-center gap-2">
                <i class="fa-solid fa-plus-circle text-sm"></i>
                <span>Create Separate Bank Account</span>
            </button>
        </div>
    </div>

    <!-- Alert / Assurance Banner -->
    <div class="bg-gradient-to-r from-emerald-50 via-teal-50 to-sky-50 border border-emerald-200/80 rounded-2xl p-4.5 shadow-sm">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 text-sm shadow">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div class="text-xs text-slate-700 leading-relaxed">
                <strong class="text-emerald-950 font-bold">Independent Separate Bank Accounts:</strong>
                Each bank account you add is stored as an independent record in your business ledger. When you add a new bank (e.g. Bank of Baroda, HDFC, SBI, ICICI), your existing bank accounts remain <strong>100% safe, untouched and intact</strong>. On every invoice or quotation, you can choose which bank appears on the printed PDF.
            </div>
        </div>
    </div>

    <!-- Metrics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 text-xl">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <div class="text-xs font-bold uppercase text-slate-400">Total Bank Accounts</div>
                <div class="text-2xl font-black text-slate-800">{{ $accounts->count() }} Separate Account(s)</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 text-xl">
                <i class="fa-solid fa-star"></i>
            </div>
            <div>
                <div class="text-xs font-bold uppercase text-slate-400">Primary Default Bank</div>
                @php $defaultAcc = $accounts->firstWhere('is_default', true) ?: $accounts->first(); @endphp
                <div class="text-sm font-black text-slate-800 truncate max-w-[220px]">
                    {{ $defaultAcc ? $defaultAcc->bank_name : 'No default account set' }}
                </div>
                <div class="text-[11px] text-slate-500 font-mono">
                    {{ $defaultAcc ? 'A/C: ' . $defaultAcc->account_number : '—' }}
                </div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 text-xl">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div>
                <div class="text-xs font-bold uppercase text-slate-400">Invoice Switcher Enabled</div>
                <div class="text-sm font-bold text-slate-800">Dynamic Multi-Bank Selection</div>
                <div class="text-[11px] text-emerald-600 font-semibold">Ready on All 9 PDF Themes</div>
            </div>
        </div>
    </div>

    <!-- Bank Accounts List -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-slate-800">All Registered Business Bank Accounts</h2>
                <span class="text-xs bg-slate-100 text-slate-600 font-semibold px-2 py-0.5 rounded-full">
                    {{ $accounts->count() }} Active
                </span>
            </div>
            <div class="text-xs text-slate-400">
                Click <i class="fa-solid fa-star text-amber-400"></i> Set Default to change your default invoice bank
            </div>
        </div>

        @if($accounts->isEmpty())
            <div class="p-12 text-center space-y-4">
                <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-3xl">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-700">No Separate Bank Accounts Added Yet</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                        Add your first business bank account (State Bank of India, HDFC, Bank of Baroda, ICICI, etc.) for customer NEFT/RTGS payments and dynamic UPI QR code settlement.
                    </p>
                </div>
                <button type="button" @click="showAddModal = true" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow inline-flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    <span>Add First Bank Account</span>
                </button>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($accounts as $acc)
                    <div class="p-5 hover:bg-slate-50/70 transition flex flex-col lg:flex-row lg:items-center justify-between gap-4 {{ $acc->is_default ? 'bg-emerald-50/20' : '' }}">
                        <div class="flex items-start gap-3.5">
                            <div class="w-11 h-11 rounded-xl {{ $acc->is_default ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }} flex items-center justify-center text-lg shrink-0 shadow-sm">
                                <i class="fa-solid fa-building-columns"></i>
                            </div>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-black text-slate-800">{{ $acc->bank_name }}</h3>
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ $acc->account_type ?: 'Current Account' }}
                                    </span>
                                    @if($acc->is_default)
                                        <span class="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center gap-1">
                                            <i class="fa-solid fa-circle-check text-emerald-600"></i> Primary Default on Invoices
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-600">
                                    <strong>Beneficiary:</strong> {{ $acc->account_name }}
                                </div>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 font-mono">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="text-slate-400 font-sans">A/C:</span>
                                        <strong class="text-slate-800">{{ $acc->account_number }}</strong>
                                        <button type="button" @click="copyToClipboard('{{ $acc->account_number }}', 'Account Number copied!')" class="text-slate-400 hover:text-emerald-600" title="Copy Account Number">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="text-slate-400 font-sans">IFSC:</span>
                                        <strong class="text-indigo-700">{{ $acc->ifsc_code }}</strong>
                                        <button type="button" @click="copyToClipboard('{{ $acc->ifsc_code }}', 'IFSC Code copied!')" class="text-slate-400 hover:text-emerald-600" title="Copy IFSC">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </span>
                                    @if($acc->branch)
                                        <span class="font-sans text-slate-600">
                                            <i class="fa-solid fa-location-dot text-slate-400 mr-0.5"></i> {{ $acc->branch }}
                                        </span>
                                    @endif
                                    @if($acc->swift_code)
                                        <span>
                                            <span class="text-slate-400 font-sans">SWIFT:</span> {{ $acc->swift_code }}
                                        </span>
                                    @endif
                                    @if($acc->upi_id)
                                        <span class="text-teal-700">
                                            <i class="fa-solid fa-qrcode text-teal-500 mr-0.5"></i> UPI: {{ $acc->upi_id }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center gap-2 shrink-0 self-end lg:self-center">
                            @if(!$acc->is_default)
                                <form action="{{ route('business.bank-accounts.set-default', $acc) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 text-xs font-bold rounded-lg border border-slate-200 transition inline-flex items-center gap-1">
                                        <i class="fa-solid fa-star text-amber-500"></i>
                                        <span>Make Default</span>
                                    </button>
                                </form>
                            @endif

                            <button type="button" @click="openEdit({{ json_encode($acc) }})" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg transition inline-flex items-center gap-1">
                                <i class="fa-solid fa-pen-to-square"></i>
                                <span>Edit</span>
                            </button>

                            <form action="{{ route('business.bank-accounts.destroy', $acc) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete bank account {{ $acc->bank_name }}?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete Account">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Modal: CREATE SEPARATE BANK ACCOUNT -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 space-y-4" @click.outside="showAddModal = false">
            <div class="flex items-center justify-between border-b pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-sm shadow">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-800">Create Separate Bank Account</h3>
                        <p class="text-[11px] text-slate-500">Will be saved as an independent account without overwriting existing accounts.</p>
                    </div>
                </div>
                <button type="button" @click="showAddModal = false" class="text-slate-400 hover:text-slate-600 text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form action="{{ route('business.bank-accounts.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Bank Name *</label>
                        <input list="popular-banks-list" type="text" name="bank_name" required placeholder="e.g. State Bank of India, HDFC Bank, Bank of Baroda" class="w-full border rounded-lg px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-emerald-500">
                        <datalist id="popular-banks-list">
                            @foreach($popularBanks as $pb)
                                <option value="{{ $pb }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Account Holder Name *</label>
                        <input type="text" name="account_name" value="{{ $business->business_name }}" required placeholder="Legal entity or proprietor name" class="w-full border rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Account Type</label>
                        <select name="account_type" class="w-full border rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500">
                            <option value="Current Account">Current Account (Default)</option>
                            <option value="Savings Account">Savings Account</option>
                            <option value="Overdraft Account (OD)">Overdraft Account (OD)</option>
                            <option value="Cash Credit Account (CC)">Cash Credit Account (CC)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Account Number *</label>
                        <input type="text" name="account_number" required placeholder="e.g. 50200059281742" class="w-full border rounded-lg px-3 py-2 text-xs font-mono font-bold focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">IFSC Code *</label>
                        <input type="text" name="ifsc_code" required placeholder="e.g. HDFC0000542 / BARB0PARLIA" class="w-full border rounded-lg px-3 py-2 text-xs font-mono font-bold uppercase focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Branch Name / Address</label>
                        <input type="text" name="branch" placeholder="e.g. Andheri MIDC Branch, Mumbai" class="w-full border rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Merchant UPI VPA ID (For Dynamic QR)</label>
                        <input type="text" name="upi_id" placeholder="e.g. yourname@hdfcbank" class="w-full border rounded-lg px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">SWIFT / BIC Code (Optional for Exports)</label>
                        <input type="text" name="swift_code" placeholder="e.g. HDFCINBB" class="w-full border rounded-lg px-3 py-2 text-xs font-mono uppercase focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Opening Balance (₹)</label>
                        <input type="number" step="0.01" name="opening_balance" value="0.00" class="w-full border rounded-lg px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="md:col-span-2 bg-emerald-50/70 p-3 rounded-xl border border-emerald-200">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="is_default" value="1" class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="text-xs font-bold text-emerald-950">Set as Primary Default Bank on Invoices</span>
                                <p class="text-[11px] text-emerald-800">
                                    When checked, this account becomes the default on new invoices. Your other bank accounts will remain fully intact and can still be selected anytime!
                                </p>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t">
                    <button type="button" @click="showAddModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-md transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Save Separate Bank Account</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: EDIT SEPARATE BANK ACCOUNT -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 space-y-4" @click.outside="showEditModal = false">
            <div class="flex items-center justify-between border-b pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-sm shadow">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-800">Edit Bank Account</h3>
                        <p class="text-[11px] text-slate-500">Editing this account will only affect this specific record.</p>
                    </div>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="'{{ url('/business/bank-accounts') }}/' + editAcc.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Bank Name *</label>
                        <input list="popular-banks-list-edit" type="text" name="bank_name" x-model="editAcc.bank_name" required class="w-full border rounded-lg px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-indigo-500">
                        <datalist id="popular-banks-list-edit">
                            @foreach($popularBanks as $pb)
                                <option value="{{ $pb }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Account Holder Name *</label>
                        <input type="text" name="account_name" x-model="editAcc.account_name" required class="w-full border rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Account Type</label>
                        <select name="account_type" x-model="editAcc.account_type" class="w-full border rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-indigo-500">
                            <option value="Current Account">Current Account</option>
                            <option value="Savings Account">Savings Account</option>
                            <option value="Overdraft Account (OD)">Overdraft Account (OD)</option>
                            <option value="Cash Credit Account (CC)">Cash Credit Account (CC)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Account Number *</label>
                        <input type="text" name="account_number" x-model="editAcc.account_number" required class="w-full border rounded-lg px-3 py-2 text-xs font-mono font-bold focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">IFSC Code *</label>
                        <input type="text" name="ifsc_code" x-model="editAcc.ifsc_code" required class="w-full border rounded-lg px-3 py-2 text-xs font-mono font-bold uppercase focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Branch Name / Address</label>
                        <input type="text" name="branch" x-model="editAcc.branch" class="w-full border rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Merchant UPI VPA ID</label>
                        <input type="text" name="upi_id" x-model="editAcc.upi_id" class="w-full border rounded-lg px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">SWIFT / BIC Code</label>
                        <input type="text" name="swift_code" x-model="editAcc.swift_code" class="w-full border rounded-lg px-3 py-2 text-xs font-mono uppercase focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Opening Balance (₹)</label>
                        <input type="number" step="0.01" name="opening_balance" x-model="editAcc.opening_balance" class="w-full border rounded-lg px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="md:col-span-2 bg-indigo-50/70 p-3 rounded-xl border border-indigo-200">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="is_default" value="1" :checked="editAcc.is_default" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="text-xs font-bold text-indigo-950">Set as Primary Default Bank on Invoices</span>
                                <p class="text-[11px] text-indigo-800">
                                    When checked, this account becomes the default on new invoices without affecting other saved accounts.
                                </p>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow-md transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Update Bank Account</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
