<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Salary Payslip — {{ $record->employee?->name }} ({{ $record->pay_month }})</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 p-6 text-slate-800 antialiased">
    <div class="max-w-3xl mx-auto bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
        <div class="flex items-start justify-between border-b border-slate-200 pb-5 mb-6">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">{{ $business->business_name ?? 'TaxKrit Enterprise' }}</h1>
                @if($business->gstin)
                    <p class="text-xs font-mono text-slate-500 mt-0.5">GSTIN: {{ $business->gstin }}</p>
                @endif
                @if($business->address)
                    <p class="text-xs text-slate-500 mt-0.5">{{ $business->address }}</p>
                @endif
            </div>
            <div class="text-right">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-violet-100 text-violet-800 uppercase">Salary Payslip</span>
                <p class="text-sm font-bold text-slate-800 mt-2">Pay Period: {{ \Carbon\Carbon::createFromFormat('Y-m', $record->pay_month)->format('F Y') }}</p>
                <p class="text-xs text-slate-500">Status: <strong class="{{ $record->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">{{ strtoupper($record->payment_status) }}</strong></p>
            </div>
        </div>

        @php $p = $record->employee?->permissions_json ?? []; @endphp
        <div class="grid grid-cols-2 gap-4 bg-slate-50 rounded-xl p-4 border border-slate-200 text-xs mb-6">
            <div class="space-y-1">
                <div><span class="text-slate-500">Employee Name:</span> <strong class="text-slate-900">{{ $record->employee?->name }}</strong></div>
                <div><span class="text-slate-500">Designation:</span> <strong>{{ $p['designation'] ?? ucfirst(str_replace('_', ' ', $record->employee?->role ?? 'Staff')) }}</strong></div>
                <div><span class="text-slate-500">Department:</span> <strong>{{ $p['department'] ?? 'General' }}</strong></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-500">PAN / UAN:</span> <strong class="font-mono">{{ $p['pan_number'] ?? '—' }} / {{ $p['uan_number'] ?? '—' }}</strong></div>
                <div><span class="text-slate-500">Attendance:</span> <strong>{{ $record->present_days }} / {{ $record->working_days }} Days</strong> (Leave: {{ $record->leave_days }})</div>
                <div><span class="text-slate-500">Bank Account:</span> <strong class="font-mono">{{ $p['bank_account'] ?? '—' }}</strong></div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="bg-emerald-50 px-4 py-2 font-bold text-xs uppercase text-emerald-800 border-b border-slate-200">Earnings</div>
                <table class="w-full text-xs">
                    <tbody class="divide-y divide-slate-100">
                        <tr><td class="px-4 py-2">Basic Salary</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->basic_salary, 2) }}</td></tr>
                        <tr><td class="px-4 py-2">House Rent Allowance (HRA)</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->hra, 2) }}</td></tr>
                        <tr><td class="px-4 py-2">Other Allowances</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->allowances, 2) }}</td></tr>
                        <tr><td class="px-4 py-2">Bonus / Overtime</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->bonus, 2) }}</td></tr>
                    </tbody>
                    <tfoot class="bg-slate-50 font-bold border-t">
                        <tr><td class="px-4 py-2.5">Gross Earnings</td><td class="px-4 py-2.5 text-right font-mono">₹{{ number_format($record->gross_salary, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="bg-rose-50 px-4 py-2 font-bold text-xs uppercase text-rose-800 border-b border-slate-200">Deductions</div>
                <table class="w-full text-xs">
                    <tbody class="divide-y divide-slate-100">
                        <tr><td class="px-4 py-2">Provident Fund (PF - 12%)</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->pf_deduction, 2) }}</td></tr>
                        <tr><td class="px-4 py-2">ESI Contribution (0.75%)</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->esi_deduction, 2) }}</td></tr>
                        <tr><td class="px-4 py-2">Professional Tax (PT)</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->professional_tax, 2) }}</td></tr>
                        <tr><td class="px-4 py-2">TDS (Income Tax Sec 192)</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->tds_deduction, 2) }}</td></tr>
                        <tr><td class="px-4 py-2">Salary Advance / Other</td><td class="px-4 py-2 text-right font-mono">₹{{ number_format($record->advance_deduction, 2) }}</td></tr>
                    </tbody>
                    <tfoot class="bg-slate-50 font-bold border-t">
                        <tr><td class="px-4 py-2.5">Total Deductions</td><td class="px-4 py-2.5 text-right font-mono text-rose-700">₹{{ number_format($record->total_deductions, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 flex items-center justify-between">
            <div>
                <div class="text-xs font-bold uppercase text-indigo-700">Net Payable Salary</div>
                @if($record->notes)
                    <div class="text-xs text-slate-500 mt-0.5">Note: {{ $record->notes }}</div>
                @endif
            </div>
            <div class="text-2xl font-extrabold font-mono text-indigo-900">₹{{ number_format($record->net_salary, 2) }}</div>
        </div>

        <div class="mt-6 flex justify-end gap-3 no-print">
            <button onclick="window.print()" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow">
                Print / Save PDF Payslip
            </button>
        </div>
    </div>
</body>
</html>
