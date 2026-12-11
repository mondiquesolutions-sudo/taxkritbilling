@extends('layouts.app')
@section('title', 'Employee Portal — Attendance, Leaves & Salary Slips')

@section('content')
<div class="space-y-6" x-data="{ tab: 'attendance' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4 bg-gradient-to-r from-emerald-700 to-teal-700 text-white p-6 rounded-2xl shadow-sm">
        <div>
            <div class="text-xs uppercase tracking-widest text-emerald-200 font-bold">Employee Self-Service Portal</div>
            <h2 class="text-2xl font-extrabold mt-0.5">Welcome, {{ $user->name }}</h2>
            <p class="text-xs text-emerald-100 mt-1">
                {{ $user->permissions_json['designation'] ?? ucfirst(str_replace('_', ' ', $user->role)) }}
                @if(!empty($user->permissions_json['department'])) • {{ $user->permissions_json['department'] }} @endif
                • {{ $business->business_name }}
            </p>
        </div>

        {{-- Today Check-In / Check-Out --}}
        <div class="flex flex-wrap items-center gap-2 bg-white/10 p-3 rounded-xl border border-white/20">
            @if(!$todayAttendance || !$todayAttendance->check_in_time)
                <form method="POST" action="{{ route('employee.check-in') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-white text-emerald-800 hover:bg-emerald-50 text-xs font-extrabold rounded-xl shadow inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-right-to-bracket"></i> Check In Now ({{ now()->format('h:i A') }})
                    </button>
                </form>
            @elseif(!$todayAttendance->check_out_time)
                <div class="text-xs font-semibold pr-2">
                    In: <span class="font-mono font-bold">{{ $todayAttendance->check_in_time }}</span>
                </div>
                <form method="POST" action="{{ route('employee.check-out') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-amber-400 text-slate-900 hover:bg-amber-300 text-xs font-extrabold rounded-xl shadow inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-right-from-bracket"></i> Check Out ({{ now()->format('h:i A') }})
                    </button>
                </form>
            @else
                <div class="text-xs font-semibold">
                    <i class="fa-solid fa-circle-check text-emerald-300 mr-1"></i>
                    Today: {{ $todayAttendance->check_in_time }} – {{ $todayAttendance->check_out_time }} ({{ $todayAttendance->work_hours }} hrs)
                </div>
            @endif
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Present This Month</div>
            <div class="mt-1 text-2xl font-extrabold text-emerald-700">{{ $stats['present_this_month'] }} Days</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Approved Leaves</div>
            <div class="mt-1 text-2xl font-extrabold text-indigo-700">{{ $stats['approved_leaves'] }} Days</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Pending Leave Requests</div>
            <div class="mt-1 text-2xl font-extrabold text-amber-600">{{ $stats['pending_leaves'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Latest Net Pay / CTC</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-900">₹{{ number_format($stats['latest_net_salary'], 2) }}</div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200">
        <button @click="tab = 'attendance'" :class="tab === 'attendance' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-slate-500'"
                class="px-4 py-2.5 text-sm font-bold border-b-2 rounded-t-lg transition">
            <i class="fa-solid fa-clock mr-1.5"></i> Attendance Management
        </button>
        <button @click="tab = 'leaves'" :class="tab === 'leaves' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-slate-500'"
                class="px-4 py-2.5 text-sm font-bold border-b-2 rounded-t-lg transition">
            <i class="fa-solid fa-calendar-minus mr-1.5"></i> Leave Management
        </button>
        <button @click="tab = 'payslips'" :class="tab === 'payslips' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-slate-500'"
                class="px-4 py-2.5 text-sm font-bold border-b-2 rounded-t-lg transition">
            <i class="fa-solid fa-file-invoice-dollar mr-1.5"></i> My Salary Slips
        </button>
    </div>

    {{-- TAB 1: Attendance --}}
    <div x-show="tab === 'attendance'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Check-In</th>
                        <th class="px-4 py-3">Check-Out</th>
                        <th class="px-4 py-3 text-right">Work Hours</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Approval</th>
                        <th class="px-4 py-3">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($attendances as $att)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-bold">{{ $att->attendance_date?->format('d M Y') }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $att->check_in_time ?? '—' }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $att->check_out_time ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((float)$att->work_hours, 2) }} hrs</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ str_replace('_', ' ', $att->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $att->approval_status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($att->approval_status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $att->approval_status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $att->admin_remarks ?: $att->remarks ?: '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400">No attendance logs yet. Click "Check In Now" above to mark today's attendance.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB 2: Leave Management --}}
    <div x-show="tab === 'leaves'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3"><i class="fa-solid fa-paper-plane text-emerald-600 mr-1.5"></i>Apply for Leave</h3>
            <form method="POST" action="{{ route('employee.leaves.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Leave Type *</label>
                    <select name="leave_type" required class="w-full border rounded-lg px-3 py-2 bg-white text-xs">
                        <option value="casual">Casual Leave (CL)</option>
                        <option value="sick">Sick Leave (SL)</option>
                        <option value="earned">Earned / Privilege Leave (EL)</option>
                        <option value="unpaid">Unpaid Leave (LWP)</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">From Date *</label>
                        <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required class="w-full border rounded-lg px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">To Date *</label>
                        <input type="date" name="end_date" value="{{ date('Y-m-d') }}" required class="w-full border rounded-lg px-3 py-2 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Reason *</label>
                    <textarea name="reason" rows="3" required class="w-full border rounded-lg px-3 py-2 text-xs" placeholder="Brief reason for leave..."></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow">
                    Submit Leave Request
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                        <tr>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Dates</th>
                            <th class="px-4 py-3 text-center">Days</th>
                            <th class="px-4 py-3">Reason</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3">Admin Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($leaves as $lv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-xs font-bold uppercase text-slate-700">{{ $lv->leave_type }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $lv->start_date?->format('d M') }} – {{ $lv->end_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-center font-mono text-xs font-bold">{{ $lv->total_days }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $lv->reason }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $lv->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($lv->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $lv->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $lv->admin_remarks ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-slate-400">No leave requests submitted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 3: My Salary Slips --}}
    <div x-show="tab === 'payslips'" x-cloak class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b">
                    <tr>
                        <th class="px-4 py-3">Pay Month</th>
                        <th class="px-4 py-3 text-center">Days</th>
                        <th class="px-4 py-3 text-right">Gross (₹)</th>
                        <th class="px-4 py-3 text-right">PF / ESI / PT / TDS</th>
                        <th class="px-4 py-3 text-right">Net Salary (₹)</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Salary Slip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($payslips as $rec)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-bold">{{ $rec->pay_month }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs">{{ $rec->present_days }}/{{ $rec->working_days }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs">₹{{ number_format($rec->gross_salary, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-rose-600">
                            -₹{{ number_format($rec->total_deductions, 2) }}
                            <div class="text-[10px] text-slate-400">PF {{ number_format($rec->pf_deduction, 0) }} • ESI {{ number_format($rec->esi_deduction, 0) }} • TDS {{ number_format($rec->tds_deduction, 0) }}</div>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-extrabold text-slate-900">₹{{ number_format($rec->net_salary, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $rec->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $rec->payment_status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('payroll.payslip', $rec->id) }}" target="_blank" class="px-3 py-1 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-bold">
                                <i class="fa-solid fa-print mr-1"></i> View / Print Slip
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400">No salary slips generated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
