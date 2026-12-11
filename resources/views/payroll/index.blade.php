@extends('layouts.app')
@section('title', 'Payroll & HR — TaxKrit GST ERP')

@section('content')
<div class="space-y-6" x-data="{
    tab: '{{ in_array(request('tab'), ['payroll', 'hr', 'leaves', 'attendance']) ? request('tab') : 'payroll' }}',
    showEditModal: false,
    showHrModal: false,
    showAddStaffModal: false,
    editRecord: {},
    editHrUser: {},
    autoCalcStatutory() {
        const wd = Math.max(1, parseFloat(this.editRecord.working_days || 26));
        const pd = Math.max(0, Math.min(wd, parseFloat(this.editRecord.present_days ?? wd)));
        const ratio = pd / wd;
        const basic = parseFloat(this.editRecord.basic_salary || 0) * ratio;
        const hra = parseFloat(this.editRecord.hra || 0) * ratio;
        const allow = parseFloat(this.editRecord.allowances || 0) * ratio;
        const bonus = parseFloat(this.editRecord.bonus || 0);
        const gross = basic + hra + allow + bonus;

        this.editRecord.pf_deduction = basic > 0 ? (Math.min(basic, 15000) * 0.12).toFixed(2) : '0.00';
        this.editRecord.esi_deduction = (gross > 0 && gross <= 21000) ? (gross * 0.0075).toFixed(2) : '0.00';
        this.editRecord.professional_tax = gross >= 15000 ? '200.00' : '0.00';

        const taxableAnnual = Math.max(0, (gross * 12) - 75000);
        let annualTax = 0;
        if (taxableAnnual > 1200000) {
            const slabs = [[400000,0],[400000,0.05],[400000,0.10],[400000,0.15],[400000,0.20],[400000,0.25],[1e12,0.30]];
            let rem = taxableAnnual;
            for (const [lim, rate] of slabs) {
                if (rem <= 0) break;
                const chunk = Math.min(rem, lim);
                annualTax += chunk * rate;
                rem -= chunk;
            }
            annualTax *= 1.04;
        }
        this.editRecord.tds_deduction = annualTax > 0 ? (annualTax / 12).toFixed(2) : '0.00';
    }
}">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">
                <i class="fa-solid fa-money-check-dollar text-violet-600 mr-2"></i>Payroll &amp; HR Management
            </h2>
            <p class="text-sm text-slate-500">Run monthly payroll, manage attendance, PF/ESI/PT/TDS deductions, employee HR profiles &amp; printable payslips.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="showAddStaffModal = true" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-user-plus"></i> Add Staff
            </button>
            <a href="{{ route('staff.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-users-gear"></i> Manage All Staff
            </a>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Active Staff</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $stats['active_staff'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Eligible for monthly payroll</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Gross Payroll ({{ $payMonth }})</div>
            <div class="mt-1 text-2xl font-extrabold text-indigo-700">₹{{ number_format($stats['total_gross'], 2) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Before statutory deductions</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Pending Payout</div>
            <div class="mt-1 text-2xl font-extrabold text-amber-600">₹{{ number_format($stats['pending_amount'], 2) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Net salary awaiting disbursement</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Paid This Month</div>
            <div class="mt-1 text-2xl font-extrabold text-emerald-600">₹{{ number_format($stats['paid_amount'], 2) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Disbursed &amp; settled</div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200">
        <button @click="tab = 'payroll'" :class="tab === 'payroll' ? 'border-violet-600 text-violet-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-sm font-bold border-b-2 rounded-t-lg transition">
            <i class="fa-solid fa-file-invoice-dollar mr-1.5"></i> Monthly Payroll Register
        </button>
        <button @click="tab = 'hr'" :class="tab === 'hr' ? 'border-violet-600 text-violet-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-sm font-bold border-b-2 rounded-t-lg transition">
            <i class="fa-solid fa-id-card mr-1.5"></i> Employee HR &amp; Salary Structure
        </button>
        <button @click="tab = 'leaves'" :class="tab === 'leaves' ? 'border-violet-600 text-violet-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-sm font-bold border-b-2 rounded-t-lg transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-calendar-minus"></i> Leave Approvals
            @if(($pendingLeavesCount ?? 0) > 0)
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-amber-500 text-white font-extrabold">{{ $pendingLeavesCount }}</span>
            @endif
        </button>
        <button @click="tab = 'attendance'" :class="tab === 'attendance' ? 'border-violet-600 text-violet-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-sm font-bold border-b-2 rounded-t-lg transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-calendar-check"></i> Attendance &amp; Approvals
            @if(($pendingAttendanceCount ?? 0) > 0)
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-amber-500 text-white font-extrabold">{{ $pendingAttendanceCount }}</span>
            @endif
        </button>
    </div>

    {{-- TAB 1: Monthly Payroll Register --}}
    <div x-show="tab === 'payroll'" class="space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-end justify-between gap-4">
            <form method="GET" action="{{ route('payroll.index') }}" class="flex items-end gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Select Pay Month</label>
                    <input type="month" name="month" value="{{ $payMonth }}" class="border border-slate-300 rounded-xl px-3 py-2 text-sm font-semibold">
                </div>
                <button type="submit" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-xl border border-slate-300">
                    Load Month
                </button>
            </form>

            <form method="POST" action="{{ route('payroll.generate') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="pay_month" value="{{ $payMonth }}">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Working Days</label>
                    <input type="number" name="working_days" value="26" min="1" max="31" class="w-20 border border-slate-300 rounded-xl px-3 py-2 text-sm font-semibold">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pb-2">
                    <input type="checkbox" name="apply_statutory" value="1" checked class="rounded border-slate-300 text-violet-600">
                    Auto-calculate PF / ESI / PT / TDS
                </label>
                <button type="submit" class="px-4 py-2.5 bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Generate / Sync Payroll
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                        <tr>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3 text-center">Attendance</th>
                            <th class="px-4 py-3 text-right">Gross (₹)</th>
                            <th class="px-4 py-3 text-right">Deductions (₹)</th>
                            <th class="px-4 py-3 text-right">Net Pay (₹)</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($records as $rec)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $rec->employee?->name ?? 'Employee #' . $rec->user_id }}</div>
                                <div class="text-xs text-slate-500">{{ $rec->employee?->permissions_json['designation'] ?? ucfirst(str_replace('_', ' ', $rec->employee?->role ?? 'Staff')) }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-xs">
                                {{ $rec->present_days }} / {{ $rec->working_days }} days
                                @if($rec->leave_days > 0)
                                    <div class="text-[10px] text-rose-500">{{ $rec->leave_days }} leave</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs">₹{{ number_format($rec->gross_salary, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-rose-600">-₹{{ number_format($rec->total_deductions, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-sm font-extrabold text-slate-900">₹{{ number_format($rec->net_salary, 2) }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($rec->payment_status === 'paid')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                        PAID ({{ strtoupper($rec->payment_mode ?? 'BANK') }})
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">PENDING</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                <button @click="editRecord = {{ json_encode([
                                    'id' => $rec->id,
                                    'name' => $rec->employee?->name ?? 'Employee',
                                    'working_days' => $rec->working_days,
                                    'present_days' => $rec->present_days,
                                    'leave_days' => $rec->leave_days,
                                    'basic_salary' => $rec->basic_salary,
                                    'hra' => $rec->hra,
                                    'allowances' => $rec->allowances,
                                    'bonus' => $rec->bonus,
                                    'pf_deduction' => $rec->pf_deduction,
                                    'esi_deduction' => $rec->esi_deduction,
                                    'professional_tax' => $rec->professional_tax,
                                    'tds_deduction' => $rec->tds_deduction,
                                    'advance_deduction' => $rec->advance_deduction,
                                    'notes' => $rec->notes,
                                ]) }}; showEditModal = true"
                                    class="px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg text-xs font-semibold hover:bg-amber-100">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </button>

                                @if($rec->payment_status !== 'paid')
                                <form method="POST" action="{{ route('payroll.mark-paid', $rec->id) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="payment_mode" value="bank_transfer">
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold hover:bg-emerald-100">
                                        <i class="fa-solid fa-check"></i> Mark Paid
                                    </button>
                                </form>
                                @endif

                                <a href="{{ route('payroll.payslip', $rec->id) }}" target="_blank" class="px-2.5 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-semibold hover:bg-indigo-100 inline-flex items-center gap-1">
                                    <i class="fa-solid fa-print"></i> Payslip
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-slate-400">
                                <i class="fa-solid fa-calendar-check text-3xl mb-2 block text-slate-300"></i>
                                No payroll records generated for <strong>{{ $payMonth }}</strong> yet. Click <strong>Generate / Sync Payroll</strong> above.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 2: Employee HR & Salary Structure --}}
    <div x-show="tab === 'hr'" x-cloak class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Employee HR &amp; Salary Sheet Structure</h3>
                <p class="text-xs text-slate-500">Add employees, set monthly gross salary, designation, department, PAN/UAN &amp; bank details.</p>
            </div>
            <button type="button" @click="showAddStaffModal = true" class="px-3.5 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-user-plus"></i> Add Staff
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">Employee</th>
                        <th class="px-4 py-3">Designation &amp; Dept</th>
                        <th class="px-4 py-3">PAN / UAN</th>
                        <th class="px-4 py-3 text-right">Monthly Salary (₹)</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">HR Profile</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($staffList as $emp)
                    @php $p = $emp->permissions_json ?? []; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900">{{ $emp->name }}</div>
                            <div class="text-xs text-slate-500">{{ $emp->email }} {{ $emp->phone ? '• ' . $emp->phone : '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-semibold text-slate-800">{{ $p['designation'] ?? ucfirst(str_replace('_', ' ', $emp->role)) }}</div>
                            <div class="text-slate-400">{{ $p['department'] ?? 'General' }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">
                            <div>PAN: {{ $p['pan_number'] ?? '—' }}</div>
                            <div class="text-[11px] text-slate-400">UAN: {{ $p['uan_number'] ?? '—' }}</div>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                            ₹{{ number_format((float) ($p['salary'] ?? 0), 2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $emp->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ $emp->is_active ? 'ACTIVE' : 'INACTIVE' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button @click="editHrUser = {{ json_encode([
                                'id' => $emp->id,
                                'name' => $emp->name,
                                'salary' => $p['salary'] ?? 0,
                                'designation' => $p['designation'] ?? '',
                                'department' => $p['department'] ?? '',
                                'joining_date' => $p['joining_date'] ?? '',
                                'pan_number' => $p['pan_number'] ?? '',
                                'uan_number' => $p['uan_number'] ?? '',
                                'bank_account' => $p['bank_account'] ?? '',
                            ]) }}; showHrModal = true"
                                class="px-3 py-1.5 bg-violet-50 text-violet-700 rounded-lg text-xs font-bold hover:bg-violet-100">
                                <i class="fa-solid fa-sliders mr-1"></i> Configure CTC &amp; HR
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                            No staff members found. <a href="{{ route('staff.index') }}" class="text-violet-600 font-bold hover:underline">Add Staff Members</a> first.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB 3: Leave Management & Approvals --}}
    <div x-show="tab === 'leaves'" x-cloak class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Employee Leave Requests &amp; Approval System</h3>
                <p class="text-xs text-slate-500">Approve or reject staff leave requests. Approved unpaid leaves automatically adjust monthly payroll.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">Employee</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Dates</th>
                        <th class="px-4 py-3 text-center">Days</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Approval Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($leaves ?? [] as $lv)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-900">{{ $lv->employee?->name ?? 'Staff #' . $lv->user_id }}</td>
                        <td class="px-4 py-3 text-xs font-bold uppercase text-indigo-700">{{ $lv->leave_type }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $lv->start_date?->format('d M') }} – {{ $lv->end_date?->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs font-bold">{{ $lv->total_days }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600 max-w-xs">{{ $lv->reason }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $lv->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($lv->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $lv->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($lv->status === 'pending')
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('payroll.leaves.decision', $lv->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold">
                                            <i class="fa-solid fa-check mr-1"></i>Approve
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('payroll.leaves.decision', $lv->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold">
                                            <i class="fa-solid fa-xmark mr-1"></i>Reject
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-[11px] text-slate-400">By {{ $lv->approver?->name ?? 'Admin' }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400">No leave requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB 4: Attendance Management & Approvals --}}
    <div x-show="tab === 'attendance'" x-cloak class="space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3"><i class="fa-solid fa-user-check text-emerald-600 mr-1.5"></i>Mark / Update Staff Attendance</h3>
            <form method="POST" action="{{ route('payroll.attendance.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end text-xs">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1">Staff Member *</label>
                    <select name="user_id" required class="w-full border rounded-lg px-3 py-2 bg-white">
                        @foreach($staffList as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Date *</label>
                    <input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Status *</label>
                    <select name="status" required class="w-full border rounded-lg px-3 py-2 bg-white">
                        <option value="present">Present</option>
                        <option value="half_day">Half Day</option>
                        <option value="absent">Absent (LWP)</option>
                        <option value="on_leave">On Leave</option>
                        <option value="holiday">Holiday</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Check-In / Out</label>
                    <div class="flex gap-1">
                        <input type="text" name="check_in_time" value="09:30" class="w-1/2 border rounded-lg px-2 py-2 font-mono" placeholder="09:30">
                        <input type="text" name="check_out_time" value="18:30" class="w-1/2 border rounded-lg px-2 py-2 font-mono" placeholder="18:30">
                    </div>
                </div>
                <div>
                    <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg">
                        Save Attendance
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                        <tr>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">In / Out</th>
                            <th class="px-4 py-3 text-right">Hours</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Approval</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($attendances ?? [] as $att)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $att->employee?->name ?? 'Staff #' . $att->user_id }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $att->attendance_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $att->check_in_time ?? '—' }} / {{ $att->check_out_time ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((float)$att->work_hours, 2) }} hrs</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ str_replace('_', ' ', $att->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $att->approval_status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($att->approval_status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $att->approval_status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if($att->approval_status === 'pending')
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('payroll.attendance.decision', $att->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="approval_status" value="approved">
                                            <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('payroll.attendance.decision', $att->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="approval_status" value="rejected">
                                            <button type="submit" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400">By {{ $att->approver?->name ?? 'Admin' }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400">No attendance records for {{ $payMonth }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Edit Payroll Entry Modal --}}
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" @keydown.escape.window="showEditModal = false">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto" @click.away="showEditModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Payroll — <span x-text="editRecord.name"></span></h3>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="'/payroll/' + editRecord.id" method="POST" class="space-y-4 text-sm">
                @csrf @method('PUT')
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Working Days</label>
                        <input type="number" name="working_days" x-model="editRecord.working_days" class="w-full border rounded-lg px-3 py-2" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Present Days</label>
                        <input type="number" step="0.5" name="present_days" x-model="editRecord.present_days" class="w-full border rounded-lg px-3 py-2" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Leave Days</label>
                        <input type="number" step="0.5" name="leave_days" x-model="editRecord.leave_days" class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Basic (₹)</label>
                        <input type="number" step="0.01" name="basic_salary" x-model="editRecord.basic_salary" class="w-full border rounded-lg px-3 py-2" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">HRA (₹)</label>
                        <input type="number" step="0.01" name="hra" x-model="editRecord.hra" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Allowances (₹)</label>
                        <input type="number" step="0.01" name="allowances" x-model="editRecord.allowances" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Bonus / OT (₹)</label>
                        <input type="number" step="0.01" name="bonus" x-model="editRecord.bonus" class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-rose-600 mb-1">PF (₹)</label>
                        <input type="number" step="0.01" name="pf_deduction" x-model="editRecord.pf_deduction" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rose-600 mb-1">ESI (₹)</label>
                        <input type="number" step="0.01" name="esi_deduction" x-model="editRecord.esi_deduction" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rose-600 mb-1">Prof. Tax (₹)</label>
                        <input type="number" step="0.01" name="professional_tax" x-model="editRecord.professional_tax" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rose-600 mb-1">TDS (₹)</label>
                        <input type="number" step="0.01" name="tds_deduction" x-model="editRecord.tds_deduction" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rose-600 mb-1">Advance (₹)</label>
                        <input type="number" step="0.01" name="advance_deduction" x-model="editRecord.advance_deduction" class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 bg-violet-50 border border-violet-200 rounded-xl px-3 py-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-violet-900">
                        <input type="checkbox" name="auto_statutory" value="1" class="rounded border-violet-300 text-violet-600">
                        Auto-compute PF, ESI, PT &amp; TDS on save
                    </label>
                    <button type="button" @click="autoCalcStatutory()" class="px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white rounded-lg text-xs font-bold">
                        <i class="fa-solid fa-calculator mr-1"></i> Auto-Calculate Statutory Now
                    </button>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Remarks / Notes</label>
                    <input type="text" name="notes" x-model="editRecord.notes" class="w-full border rounded-lg px-3 py-2" placeholder="Optional payroll note">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 border rounded-xl text-xs font-bold text-slate-600">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold">Save &amp; Recalculate</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit HR & Salary Profile Modal --}}
    <div x-show="showHrModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" @keydown.escape.window="showHrModal = false">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl" @click.away="showHrModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">HR &amp; CTC Profile — <span x-text="editHrUser.name"></span></h3>
                <button @click="showHrModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="'/payroll/staff-salary/' + editHrUser.id" method="POST" class="space-y-3 text-sm">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Monthly Gross Salary / CTC (₹) *</label>
                        <input type="number" step="0.01" name="salary" x-model="editHrUser.salary" required class="w-full border rounded-lg px-3 py-2 font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Designation</label>
                        <input type="text" name="designation" x-model="editHrUser.designation" class="w-full border rounded-lg px-3 py-2" placeholder="e.g. Senior Accountant">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Department</label>
                        <input type="text" name="department" x-model="editHrUser.department" class="w-full border rounded-lg px-3 py-2" placeholder="e.g. Finance / Sales">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Joining Date</label>
                        <input type="date" name="joining_date" x-model="editHrUser.joining_date" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">PAN Number</label>
                        <input type="text" name="pan_number" x-model="editHrUser.pan_number" class="w-full border rounded-lg px-3 py-2 uppercase" placeholder="ABCDE1234F">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">UAN / PF Number</label>
                        <input type="text" name="uan_number" x-model="editHrUser.uan_number" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Salary Bank A/C</label>
                        <input type="text" name="bank_account" x-model="editHrUser.bank_account" class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showHrModal = false" class="px-4 py-2 border rounded-xl text-xs font-bold text-slate-600">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold">Save HR Profile</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Add Staff & Salary Structure Modal --}}
    <div x-show="showAddStaffModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" @keydown.escape.window="showAddStaffModal = false">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto" @click.away="showAddStaffModal = false">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900"><i class="fa-solid fa-user-plus text-violet-600 mr-1.5"></i>Add Staff &amp; Salary Structure</h3>
                <button type="button" @click="showAddStaffModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('staff.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name *</label>
                        <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2" placeholder="e.g. Rahul Sharma">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email Address *</label>
                        <input type="email" name="email" required class="w-full border rounded-lg px-3 py-2" placeholder="rahul@company.com">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Mobile / Phone</label>
                        <input type="text" name="mobile" class="w-full border rounded-lg px-3 py-2" placeholder="9876543210">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Role *</label>
                        <select name="role" required class="w-full border rounded-lg px-3 py-2 bg-white">
                            <option value="staff">Staff / Sales Executive</option>
                            <option value="manager">Manager / Inventory</option>
                            <option value="ca">Accountant / CA</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Monthly Gross Salary (₹)</label>
                        <input type="number" step="0.01" min="0" name="salary" class="w-full border rounded-lg px-3 py-2" placeholder="e.g. 25000">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Joining Date</label>
                        <input type="date" name="joining_date" value="{{ date('Y-m-d') }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Designation</label>
                        <input type="text" name="designation" class="w-full border rounded-lg px-3 py-2" placeholder="e.g. Senior Accountant">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Department</label>
                        <input type="text" name="department" class="w-full border rounded-lg px-3 py-2" placeholder="e.g. Finance / Sales">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">PAN Number</label>
                        <input type="text" name="pan_number" class="w-full border rounded-lg px-3 py-2 uppercase" placeholder="ABCDE1234F">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">UAN / PF Number</label>
                        <input type="text" name="uan_number" class="w-full border rounded-lg px-3 py-2" placeholder="Optional">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Salary Bank A/C</label>
                        <input type="text" name="bank_account" class="w-full border rounded-lg px-3 py-2" placeholder="Account Number">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status *</label>
                        <select name="status" required class="w-full border rounded-lg px-3 py-2 bg-white">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">Default login password for new staff: <code class="font-mono font-bold">TaxKrit@123</code></p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAddStaffModal = false" class="px-4 py-2 border rounded-xl text-xs font-bold text-slate-600">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold">Save Staff Member</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
