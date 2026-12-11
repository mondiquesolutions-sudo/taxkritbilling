@extends('layouts.app')
@section('title', 'AI Bank Reconciliation - Statement Scanner & Balance Sync')

@section('content')
<div class="space-y-6" x-data="{
    selectedAccountId: '{{ $accounts->first()?->id ?? '' }}',
    scanning: false,
    scanStatus: '',
    scanError: '',
    parsed: {
        bank_name: '',
        statement_period: '{{ now()->format('M Y') }}',
        opening_balance: 0,
        closing_balance: '',
        total_credits: 0,
        total_debits: 0,
        transactions: []
    },
    async scanStatement() {
        const fileInput = document.getElementById('statementFileInput');
        if (!fileInput.files.length) {
            this.scanError = 'Please choose a bank statement file (PDF, CSV, TXT, JPG, PNG) first.';
            return;
        }
        this.scanning = true;
        this.scanError = '';
        this.scanStatus = '';
        const fd = new FormData();
        fd.append('statement_file', fileInput.files[0]);
        fd.append('bank_account_id', this.selectedAccountId);
        try {
            const res = await fetch('{{ route('business.bank-reconciliation.ai-scan') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: fd
            });
            const json = await res.json();
            this.scanning = false;
            if (res.ok && json.success) {
                this.parsed = { ...this.parsed, ...json.data };
                this.scanStatus = json.message || 'Statement scanned successfully!';
            } else {
                this.scanError = json.message || 'Failed to read bank statement.';
            }
        } catch (e) {
            this.scanning = false;
            this.scanError = 'Network error while scanning bank statement.';
        }
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-scale-balanced text-indigo-600"></i>
                AI Bank Reconciliation &amp; Balance Sync
            </h1>
            <p class="text-sm text-slate-500">Upload your Bank Statement (PDF, CSV, TXT, or Image). AI extracts closing balance &amp; transactions and updates your Bank Account balance.</p>
        </div>
        <a href="{{ route('business.bank-accounts.index') }}" class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50 shadow-sm">
            <i class="fa-solid fa-building-columns mr-1.5 text-indigo-600"></i> Manage Bank Accounts
        </a>
    </div>

    <!-- Step 1: Upload Statement & AI Scan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-3">
            <h2 class="text-base font-bold text-slate-800">
                <i class="fa-solid fa-wand-magic-sparkles text-indigo-600 mr-1.5"></i>
                1. Upload Bank Statement for AI Reading
            </h2>
            <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold">
                Supports PDF, CSV, TXT, JPG, PNG
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Select Bank Account *</label>
                <select x-model="selectedAccountId" class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-semibold bg-white">
                    @forelse($accounts as $acc)
                        <option value="{{ $acc->id }}">
                            {{ $acc->bank_name }} (..{{ substr($acc->account_number, -4) }}) — Current: ₹{{ number_format((float)$acc->opening_balance, 2) }}
                        </option>
                    @empty
                        <option value="">No Bank Account Found (Add one first)</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Bank Statement File *</label>
                <input type="file" id="statementFileInput" accept=".pdf,.csv,.txt,.jpg,.jpeg,.png,.webp" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs bg-slate-50">
            </div>
            <div>
                <button type="button" @click="scanStatement()" :disabled="scanning || !selectedAccountId"
                        class="w-full px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow-sm inline-flex items-center justify-center gap-2 disabled:opacity-50">
                    <i class="fa-solid" :class="scanning ? 'fa-spinner fa-spin' : 'fa-robot'"></i>
                    <span x-text="scanning ? 'AI Reading Statement...' : 'Read Statement with AI'"></span>
                </button>
            </div>
        </div>

        <template x-if="scanStatus">
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span x-text="scanStatus"></span>
            </div>
        </template>
        <template x-if="scanError">
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span x-text="scanError"></span>
            </div>
        </template>
    </div>

    <!-- Step 2: Review Extracted Figures & Update Balance -->
    <form action="{{ route('business.bank-reconciliation.apply') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        @csrf
        <input type="hidden" name="bank_account_id" :value="selectedAccountId">
        <input type="hidden" name="transaction_count" :value="parsed.transactions ? parsed.transactions.length : 0">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-3">
            <h2 class="text-base font-bold text-slate-800">
                <i class="fa-solid fa-check-double text-emerald-600 mr-1.5"></i>
                2. Verify Extracted Balances &amp; Update Account
            </h2>
            <button type="submit" :disabled="!selectedAccountId || parsed.closing_balance === ''"
                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-sm inline-flex items-center gap-2 disabled:opacity-50">
                <i class="fa-solid fa-floppy-disk"></i> Update Bank Balance Now
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 text-xs">
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Statement Period</label>
                <input type="text" name="statement_period" x-model="parsed.statement_period" class="w-full border rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Opening Balance (₹)</label>
                <input type="number" step="0.01" name="statement_opening_balance" x-model="parsed.opening_balance" class="w-full border rounded-xl px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Total Credits (₹)</label>
                <input type="number" step="0.01" name="total_credits" x-model="parsed.total_credits" class="w-full border rounded-xl px-3 py-2 font-mono text-emerald-700">
            </div>
            <div>
                <label class="block font-bold uppercase text-slate-600 mb-1">Total Debits (₹)</label>
                <input type="number" step="0.01" name="total_debits" x-model="parsed.total_debits" class="w-full border rounded-xl px-3 py-2 font-mono text-rose-700">
            </div>
            <div>
                <label class="block font-bold uppercase text-indigo-700 mb-1">Closing Balance (₹) *</label>
                <input type="number" step="0.01" name="statement_closing_balance" x-model="parsed.closing_balance" required class="w-full border-2 border-indigo-400 rounded-xl px-3 py-2 font-mono font-bold bg-indigo-50/40">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Reconciliation Notes</label>
            <input type="text" name="notes" placeholder="e.g. Monthly bank statement verified via AI" class="w-full border rounded-xl px-3 py-2 text-xs">
        </div>

        <!-- Extracted Transactions Preview -->
        <template x-if="parsed.transactions && parsed.transactions.length > 0">
            <div class="border rounded-xl overflow-hidden">
                <div class="bg-slate-100 px-4 py-2 text-xs font-bold text-slate-700 flex justify-between">
                    <span>Extracted Transactions Preview</span>
                    <span x-text="parsed.transactions.length + ' rows'"></span>
                </div>
                <div class="max-h-64 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b text-[11px] uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Date</th>
                                <th class="px-3 py-2">Description</th>
                                <th class="px-3 py-2">Type</th>
                                <th class="px-3 py-2 text-right">Amount (₹)</th>
                                <th class="px-3 py-2 text-right">Balance (₹)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <template x-for="(tx, idx) in parsed.transactions" :key="idx">
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-1.5 font-mono" x-text="tx.date"></td>
                                    <td class="px-3 py-1.5" x-text="tx.description"></td>
                                    <td class="px-3 py-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                              :class="tx.type === 'credit' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                              x-text="tx.type"></span>
                                    </td>
                                    <td class="px-3 py-1.5 text-right font-mono" x-text="Number(tx.amount || 0).toFixed(2)"></td>
                                    <td class="px-3 py-1.5 text-right font-mono font-semibold" x-text="Number(tx.balance || 0).toFixed(2)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </form>

    <!-- Step 3: Reconciliation History -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Recent Bank Reconciliations</h3>
            <span class="text-xs text-slate-500">{{ $history->count() }} records</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] border-b">
                    <tr>
                        <th class="px-4 py-2.5">Date</th>
                        <th class="px-4 py-2.5">Bank Account</th>
                        <th class="px-4 py-2.5">Period</th>
                        <th class="px-4 py-2.5 text-right">Previous (₹)</th>
                        <th class="px-4 py-2.5 text-right">Updated Balance (₹)</th>
                        <th class="px-4 py-2.5 text-right">Difference (₹)</th>
                        <th class="px-4 py-2.5">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($history as $row)
                        @php $acc = $accounts->firstWhere('id', $row->bank_account_id); @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5">{{ \Carbon\Carbon::parse($row->reconciled_at)->format('d-M-Y H:i') }}</td>
                            <td class="px-4 py-2.5 font-semibold">{{ $acc?->bank_name ?? ('Account #' . $row->bank_account_id) }}</td>
                            <td class="px-4 py-2.5">{{ $row->statement_period }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ number_format((float)$row->previous_balance, 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-indigo-700">{{ number_format((float)$row->statement_closing_balance, 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono {{ $row->difference >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $row->difference >= 0 ? '+' : '' }}{{ number_format((float)$row->difference, 2) }}
                            </td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $row->notes }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">No bank reconciliations recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
