<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeave;
use App\Models\PayrollRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PayrollController extends Controller
{
    /**
     * Ensure payroll_records table exists even if migration has not been run yet.
     */
    protected function ensureTableExists(): void
    {
        if (!Schema::hasTable('payroll_records')) {
            Schema::create('payroll_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('pay_month', 7)->index();
                $table->unsignedSmallInteger('working_days')->default(26);
                $table->decimal('present_days', 5, 1)->default(26.0);
                $table->decimal('leave_days', 5, 1)->default(0.0);
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('hra', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('bonus', 12, 2)->default(0);
                $table->decimal('gross_salary', 12, 2)->default(0);
                $table->decimal('pf_deduction', 12, 2)->default(0);
                $table->decimal('esi_deduction', 12, 2)->default(0);
                $table->decimal('professional_tax', 12, 2)->default(0);
                $table->decimal('tds_deduction', 12, 2)->default(0);
                $table->decimal('advance_deduction', 12, 2)->default(0);
                $table->decimal('total_deductions', 12, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('pending');
                $table->string('payment_mode', 30)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('notes', 500)->nullable();
                $table->timestamps();
                $table->unique(['business_id', 'user_id', 'pay_month'], 'payroll_biz_user_month_unique');
            });
        }

        if (!Schema::hasTable('employee_attendances')) {
            Schema::create('employee_attendances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->date('attendance_date')->index();
                $table->string('check_in_time', 10)->nullable();
                $table->string('check_out_time', 10)->nullable();
                $table->decimal('work_hours', 5, 2)->default(0);
                $table->string('status', 20)->default('present');
                $table->string('approval_status', 20)->default('pending');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->string('remarks', 500)->nullable();
                $table->string('admin_remarks', 500)->nullable();
                $table->timestamps();
                $table->unique(['business_id', 'user_id', 'attendance_date'], 'emp_att_biz_user_date_unique');
            });
        }

        if (!Schema::hasTable('employee_leaves')) {
            Schema::create('employee_leaves', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('leave_type', 30)->default('casual');
                $table->date('start_date');
                $table->date('end_date');
                $table->decimal('total_days', 5, 1)->default(1.0);
                $table->string('reason', 500)->nullable();
                $table->string('status', 20)->default('pending');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->string('admin_remarks', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Auto-calculate Indian statutory payroll deductions:
     * - PF (EPF): 12% of Basic (capped at ₹15,000 wage ceiling => max ₹1,800/mo)
     * - ESI (ESIC): 0.75% of Gross if Gross <= ₹21,000
     * - Professional Tax (PT): ₹200/mo if Gross >= ₹15,000
     * - TDS (Sec 192, New Tax Regime FY 2025-26 with ₹75,000 standard deduction & Sec 87A rebate up to ₹12L taxable)
     */
    public static function calculateStatutoryDeductions(float $basic, float $gross, bool $applyStatutory = true): array
    {
        if (!$applyStatutory || $gross <= 0) {
            return ['pf' => 0.0, 'esi' => 0.0, 'pt' => 0.0, 'tds' => 0.0];
        }

        $pf  = $basic > 0 ? round(min($basic, 15000) * 0.12, 2) : 0.0;
        $esi = ($gross > 0 && $gross <= 21000) ? round($gross * 0.0075, 2) : 0.0;
        $pt  = $gross >= 15000 ? 200.00 : 0.0;

        $annualGross = $gross * 12;
        $taxableAnnual = max(0.0, $annualGross - 75000.0);
        $annualTax = 0.0;

        if ($taxableAnnual > 1200000.0) {
            $slabs = [
                [400000.0, 0.00],
                [400000.0, 0.05],
                [400000.0, 0.10],
                [400000.0, 0.15],
                [400000.0, 0.20],
                [400000.0, 0.25],
                [PHP_FLOAT_MAX, 0.30],
            ];
            $remaining = $taxableAnnual;
            foreach ($slabs as [$limit, $rate]) {
                if ($remaining <= 0) break;
                $chunk = min($remaining, $limit);
                $annualTax += $chunk * $rate;
                $remaining -= $chunk;
            }
            // Add 4% Health & Education Cess
            $annualTax = $annualTax * 1.04;
        }

        $tds = $annualTax > 0 ? round($annualTax / 12, 2) : 0.0;

        return [
            'pf'  => $pf,
            'esi' => $esi,
            'pt'  => $pt,
            'tds' => $tds,
        ];
    }

    public function index(Request $request)
    {
        $this->ensureTableExists();
        $business = auth()->user()->getOrResolveBusiness() ?? auth()->user()->business;
        $payMonth = $request->input('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $payMonth)) {
            $payMonth = now()->format('Y-m');
        }

        $staffList = User::where('business_id', $business->id)
            ->where('role', '!=', 'superadmin')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $records = PayrollRecord::with('employee')
            ->where('business_id', $business->id)
            ->where('pay_month', $payMonth)
            ->orderBy('id')
            ->get();

        $stats = [
            'active_staff'   => $staffList->where('is_active', true)->count(),
            'total_gross'    => $records->sum('gross_salary'),
            'total_net'      => $records->sum('net_salary'),
            'pending_amount' => $records->where('payment_status', 'pending')->sum('net_salary'),
            'paid_amount'    => $records->where('payment_status', 'paid')->sum('net_salary'),
        ];

        $leaves = EmployeeLeave::with(['employee', 'approver'])
            ->where('business_id', $business->id)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $attendances = EmployeeAttendance::with(['employee', 'approver'])
            ->where('business_id', $business->id)
            ->where('attendance_date', 'like', $payMonth . '%')
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->limit(150)
            ->get();

        $pendingLeavesCount = EmployeeLeave::where('business_id', $business->id)->where('status', 'pending')->count();
        $pendingAttendanceCount = EmployeeAttendance::where('business_id', $business->id)->where('approval_status', 'pending')->count();

        return view('payroll.index', compact(
            'business',
            'payMonth',
            'staffList',
            'records',
            'stats',
            'leaves',
            'attendances',
            'pendingLeavesCount',
            'pendingAttendanceCount'
        ));
    }

    public function generate(Request $request)
    {
        $this->ensureTableExists();
        $authUser = $request->user('sanctum') ?: $request->user();
        $business = $authUser?->getOrResolveBusiness() ?? $authUser?->business;
        $payMonth = $request->input('pay_month', now()->format('Y-m'));
        $workingDays = max(1, (int) $request->input('working_days', 26));
        $applyStatutory = $request->has('apply_statutory') ? (bool) $request->boolean('apply_statutory') : true;

        $staffMembers = User::where('business_id', $business->id)
            ->where('role', '!=', 'superadmin')
            ->where('is_active', true)
            ->get();

        $createdCount = 0;
        foreach ($staffMembers as $staff) {
            $existing = PayrollRecord::where('business_id', $business->id)
                ->where('user_id', $staff->id)
                ->where('pay_month', $payMonth)
                ->first();

            if ($existing) {
                continue;
            }

            $perms = $staff->permissions_json ?? [];
            $ctc = (float) ($perms['salary'] ?? 0);

            // Calculate approved attendance & unpaid leave impact for this month if logs exist
            $attLogs = EmployeeAttendance::where('business_id', $business->id)
                ->where('user_id', $staff->id)
                ->where('attendance_date', 'like', $payMonth . '%')
                ->where('approval_status', 'approved')
                ->get();

            $absentDays = $attLogs->where('status', 'absent')->count()
                + ($attLogs->where('status', 'half_day')->count() * 0.5);

            $unpaidLeaves = (float) EmployeeLeave::where('business_id', $business->id)
                ->where('user_id', $staff->id)
                ->where('status', 'approved')
                ->where('leave_type', 'unpaid')
                ->where('start_date', 'like', $payMonth . '%')
                ->sum('total_days');

            $totalLeaveDays = (float) EmployeeLeave::where('business_id', $business->id)
                ->where('user_id', $staff->id)
                ->where('status', 'approved')
                ->where('start_date', 'like', $payMonth . '%')
                ->sum('total_days');

            $unpaidDays = min($workingDays, $absentDays + $unpaidLeaves);
            $presentDays = max(0.0, round($workingDays - $unpaidDays, 1));
            $payFactor = $workingDays > 0 ? ($presentDays / $workingDays) : 1.0;

            $proRatedCtc = round($ctc * $payFactor, 2);
            $basic = round($proRatedCtc * 0.50, 2);
            $hra = round($proRatedCtc * 0.25, 2);
            $allowances = round(max(0, $proRatedCtc - $basic - $hra), 2);
            $gross = round($basic + $hra + $allowances, 2);

            $statutory = self::calculateStatutoryDeductions($basic, $gross, $applyStatutory);
            $pf = $statutory['pf'];
            $esi = $statutory['esi'];
            $pt = $statutory['pt'];
            $tds = $statutory['tds'];
            $totalDeductions = round($pf + $esi + $pt + $tds, 2);
            $net = round(max(0, $gross - $totalDeductions), 2);

            PayrollRecord::create([
                'business_id'       => $business->id,
                'user_id'           => $staff->id,
                'pay_month'         => $payMonth,
                'working_days'      => $workingDays,
                'present_days'      => $presentDays,
                'leave_days'        => $totalLeaveDays,
                'basic_salary'      => $basic,
                'hra'               => $hra,
                'allowances'        => $allowances,
                'bonus'             => 0,
                'gross_salary'      => $gross,
                'pf_deduction'      => $pf,
                'esi_deduction'     => $esi,
                'professional_tax'  => $pt,
                'tds_deduction'     => $tds,
                'advance_deduction' => 0,
                'total_deductions'  => $totalDeductions,
                'net_salary'        => $net,
                'payment_status'    => 'pending',
            ]);
            $createdCount++;
        }

        $label = Carbon::createFromFormat('Y-m', $payMonth)->format('M Y');
        return redirect()->route('payroll.index', ['month' => $payMonth])
            ->with('success', "Payroll synced for {$label}: {$createdCount} new employee sheet(s) generated (auto PF, ESI, PT & TDS applied).");
    }

    public function update(Request $request, PayrollRecord $record)
    {
        $business = auth()->user()->getOrResolveBusiness() ?? auth()->user()->business;
        abort_unless((int) $record->business_id === (int) $business->id, 403);

        $data = $request->validate([
            'working_days'      => 'required|integer|min:1|max:31',
            'present_days'      => 'required|numeric|min:0|max:31',
            'leave_days'        => 'nullable|numeric|min:0|max:31',
            'basic_salary'      => 'required|numeric|min:0',
            'hra'               => 'nullable|numeric|min:0',
            'allowances'        => 'nullable|numeric|min:0',
            'bonus'             => 'nullable|numeric|min:0',
            'pf_deduction'      => 'nullable|numeric|min:0',
            'esi_deduction'     => 'nullable|numeric|min:0',
            'professional_tax'  => 'nullable|numeric|min:0',
            'tds_deduction'     => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'notes'             => 'nullable|string|max:500',
        ]);

        $ratio = $data['working_days'] > 0
            ? min(1, max(0, ((float) $data['present_days']) / ((float) $data['working_days'])))
            : 1;

        $baseEarned = round(((float) $data['basic_salary'] + (float) ($data['hra'] ?? 0) + (float) ($data['allowances'] ?? 0)) * $ratio, 2);
        $gross = round($baseEarned + (float) ($data['bonus'] ?? 0), 2);

        if ($request->boolean('auto_statutory')) {
            $statutory = self::calculateStatutoryDeductions(round((float) $data['basic_salary'] * $ratio, 2), $gross, true);
            $pf  = $statutory['pf'];
            $esi = $statutory['esi'];
            $pt  = $statutory['pt'];
            $tds = $statutory['tds'];
        } else {
            $pf  = (float) ($data['pf_deduction'] ?? 0);
            $esi = (float) ($data['esi_deduction'] ?? 0);
            $pt  = (float) ($data['professional_tax'] ?? 0);
            $tds = (float) ($data['tds_deduction'] ?? 0);
        }

        $advance = (float) ($data['advance_deduction'] ?? 0);
        $deductions = round($pf + $esi + $pt + $tds + $advance, 2);
        $net = round(max(0, $gross - $deductions), 2);

        $record->update([
            'working_days'      => $data['working_days'],
            'present_days'      => $data['present_days'],
            'leave_days'        => $data['leave_days'] ?? max(0, $data['working_days'] - $data['present_days']),
            'basic_salary'      => $data['basic_salary'],
            'hra'               => $data['hra'] ?? 0,
            'allowances'        => $data['allowances'] ?? 0,
            'bonus'             => $data['bonus'] ?? 0,
            'gross_salary'      => $gross,
            'pf_deduction'      => $pf,
            'esi_deduction'     => $esi,
            'professional_tax'  => $pt,
            'tds_deduction'     => $tds,
            'advance_deduction' => $advance,
            'total_deductions'  => $deductions,
            'net_salary'        => $net,
            'notes'             => $data['notes'] ?? null,
        ]);

        return redirect()->route('payroll.index', ['month' => $record->pay_month])
            ->with('success', 'Payroll entry updated. Net Payable: ₹' . number_format($net, 2));
    }

    public function markPaid(Request $request, PayrollRecord $record)
    {
        $business = auth()->user()->getOrResolveBusiness() ?? auth()->user()->business;
        abort_unless((int) $record->business_id === (int) $business->id, 403);

        $record->update([
            'payment_status' => 'paid',
            'payment_mode'   => $request->input('payment_mode', 'bank_transfer'),
            'paid_at'        => now(),
        ]);

        return redirect()->route('payroll.index', ['month' => $record->pay_month])
            ->with('success', 'Salary marked as PAID for ' . ($record->employee?->name ?? 'Employee') . '.');
    }

    public function payslip(PayrollRecord $record)
    {
        $business = auth()->user()->getOrResolveBusiness() ?? auth()->user()->business;
        abort_unless((int) $record->business_id === (int) $business->id, 403);

        $record->load('employee');
        return view('payroll.payslip', compact('business', 'record'));
    }

    public function updateStaffProfile(Request $request, User $user)
    {
        $authUser = $request->user('sanctum') ?: $request->user();
        $business = $authUser?->getOrResolveBusiness() ?? $authUser?->business;
        abort_unless($business && (int) $user->business_id === (int) $business->id, 403);

        $data = $request->validate([
            'salary'       => 'required|numeric|min:0',
            'designation'  => 'nullable|string|max:100',
            'department'   => 'nullable|string|max:100',
            'joining_date' => 'nullable|date',
            'pan_number'   => 'nullable|string|max:15',
            'uan_number'   => 'nullable|string|max:25',
            'bank_account' => 'nullable|string|max:60',
        ]);

        $perms = $user->permissions_json ?? [];
        $perms['salary'] = (float) $data['salary'];
        $perms['designation'] = $data['designation'] ?? ($perms['designation'] ?? '');
        $perms['department'] = $data['department'] ?? ($perms['department'] ?? '');
        $perms['joining_date'] = $data['joining_date'] ?? ($perms['joining_date'] ?? '');
        $perms['pan_number'] = strtoupper((string) ($data['pan_number'] ?? ($perms['pan_number'] ?? '')));
        $perms['uan_number'] = $data['uan_number'] ?? ($perms['uan_number'] ?? '');
        $perms['bank_account'] = $data['bank_account'] ?? ($perms['bank_account'] ?? '');

        $user->update(['permissions_json' => $perms]);

        return $request->expectsJson()
            ? response()->json([
                'status'  => 'success',
                'message' => "HR & Salary profile updated for {$user->name}.",
                'staff'   => $user->fresh(),
            ])
            : back()->with('success', "HR & Salary profile updated for {$user->name}.");
    }

    // -------------------------------------------------------------------------
    // Mobile API Endpoints
    // -------------------------------------------------------------------------
    public function apiIndex(Request $request)
    {
        $this->ensureTableExists();
        $user = $request->user('sanctum') ?: $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business) {
            return response()->json(['status' => 'error', 'message' => 'Business not found'], 404);
        }

        $payMonth = $request->input('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $payMonth)) {
            $payMonth = now()->format('Y-m');
        }

        $staffList = User::where('business_id', $business->id)
            ->where('role', '!=', 'superadmin')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn($u) => [
                'id'          => $u->id,
                'name'        => $u->name,
                'email'       => $u->email,
                'phone'       => $u->phone,
                'role'        => $u->role,
                'is_active'   => (bool) $u->is_active,
                'salary'      => (float) ($u->permissions_json['salary'] ?? 0),
                'designation' => $u->permissions_json['designation'] ?? ucfirst(str_replace('_', ' ', $u->role)),
            ])->values();

        $records = PayrollRecord::with('employee')
            ->where('business_id', $business->id)
            ->where('pay_month', $payMonth)
            ->orderBy('id')
            ->get()
            ->map(fn($r) => [
                'id'               => $r->id,
                'user_id'          => $r->user_id,
                'employee_name'    => $r->employee?->name ?? 'Employee #' . $r->user_id,
                'designation'      => $r->employee?->permissions_json['designation'] ?? 'Staff',
                'pay_month'        => $r->pay_month,
                'working_days'     => $r->working_days,
                'present_days'     => $r->present_days,
                'gross_salary'     => (float) $r->gross_salary,
                'pf_deduction'     => (float) $r->pf_deduction,
                'esi_deduction'    => (float) $r->esi_deduction,
                'professional_tax' => (float) $r->professional_tax,
                'tds_deduction'    => (float) $r->tds_deduction,
                'total_deductions' => (float) $r->total_deductions,
                'net_salary'       => (float) $r->net_salary,
                'payment_status'   => $r->payment_status,
                'payment_mode'     => $r->payment_mode,
            ])->values();

        $leaves = EmployeeLeave::with('employee')
            ->where('business_id', $business->id)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(fn($l) => [
                'id'            => $l->id,
                'user_id'       => $l->user_id,
                'employee_name' => $l->employee?->name ?? 'Staff #' . $l->user_id,
                'leave_type'    => $l->leave_type,
                'start_date'    => $l->start_date?->toDateString(),
                'end_date'      => $l->end_date?->toDateString(),
                'total_days'    => (float) $l->total_days,
                'reason'        => $l->reason,
                'status'        => $l->status,
                'admin_remarks' => $l->admin_remarks,
            ])->values();

        $attendances = EmployeeAttendance::with('employee')
            ->where('business_id', $business->id)
            ->where('attendance_date', 'like', $payMonth . '%')
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->limit(150)
            ->get()
            ->map(fn($a) => [
                'id'              => $a->id,
                'user_id'         => $a->user_id,
                'employee_name'   => $a->employee?->name ?? 'Staff #' . $a->user_id,
                'attendance_date' => $a->attendance_date?->toDateString(),
                'check_in_time'   => $a->check_in_time,
                'check_out_time'  => $a->check_out_time,
                'work_hours'      => (float) $a->work_hours,
                'status'          => $a->status,
                'approval_status' => $a->approval_status,
                'remarks'         => $a->admin_remarks ?: $a->remarks,
            ])->values();

        return response()->json([
            'status'     => 'success',
            'pay_month'  => $payMonth,
            'stats'      => [
                'active_staff'             => $staffList->where('is_active', true)->count(),
                'total_gross'              => (float) $records->sum('gross_salary'),
                'total_net'                => (float) $records->sum('net_salary'),
                'pending_amount'           => (float) $records->where('payment_status', 'pending')->sum('net_salary'),
                'paid_amount'              => (float) $records->where('payment_status', 'paid')->sum('net_salary'),
                'pending_leaves_count'     => $leaves->where('status', 'pending')->count(),
                'pending_attendance_count' => $attendances->where('approval_status', 'pending')->count(),
            ],
            'records'     => $records,
            'staff_list'  => $staffList,
            'leaves'      => $leaves,
            'attendances' => $attendances,
        ]);
    }

    public function apiGenerate(Request $request)
    {
        $this->generate($request);
        return $this->apiIndex($request);
    }

    public function apiMarkPaid(Request $request, PayrollRecord $record)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business || (int) $record->business_id !== (int) $business->id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $record->update([
            'payment_status' => 'paid',
            'payment_mode'   => $request->input('payment_mode', 'bank_transfer'),
            'paid_at'        => now(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Salary marked as PAID.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Business Admin Leave & Attendance Management + Approval System
    // -------------------------------------------------------------------------
    public function approveLeave(Request $request, EmployeeLeave $leave)
    {
        $this->ensureTableExists();
        $authUser = $request->user('sanctum') ?: $request->user();
        $business = $authUser?->getOrResolveBusiness() ?? $authUser?->business;
        abort_unless($business && (int) $leave->business_id === (int) $business->id, 403);

        $data = $request->validate([
            'status'        => 'required|in:approved,rejected',
            'admin_remarks' => 'nullable|string|max:500',
        ]);

        $leave->update([
            'status'        => $data['status'],
            'approved_by'   => $authUser->id,
            'approved_at'   => now(),
            'admin_remarks' => $data['admin_remarks'] ?? $leave->admin_remarks,
        ]);

        // If approved, also mark attendance rows as on_leave for those dates
        if ($data['status'] === 'approved') {
            $cursor = $leave->start_date->copy();
            while ($cursor->lte($leave->end_date)) {
                EmployeeAttendance::updateOrCreate(
                    [
                        'business_id'     => $business->id,
                        'user_id'         => $leave->user_id,
                        'attendance_date' => $cursor->toDateString(),
                    ],
                    [
                        'status'          => 'on_leave',
                        'approval_status' => 'approved',
                        'approved_by'     => $authUser->id,
                        'approved_at'     => now(),
                        'remarks'         => ucfirst($leave->leave_type) . ' Leave Approved',
                    ]
                );
                $cursor->addDay();
            }
        }

        $msg = 'Leave request ' . strtoupper($data['status']) . '.';
        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg, 'leave' => $leave->fresh()])
            : redirect()->route('payroll.index', ['tab' => 'leaves'])->with('success', $msg);
    }

    public function storeAttendance(Request $request)
    {
        $this->ensureTableExists();
        $authUser = $request->user('sanctum') ?: $request->user();
        $business = $authUser?->getOrResolveBusiness() ?? $authUser?->business;
        abort_if(!$business, 403);

        $data = $request->validate([
            'user_id'         => 'required|exists:users,id',
            'attendance_date' => 'required|date',
            'status'          => 'required|in:present,absent,half_day,on_leave,holiday',
            'check_in_time'   => 'nullable|string|max:10',
            'check_out_time'  => 'nullable|string|max:10',
            'remarks'         => 'nullable|string|max:500',
        ]);

        $staff = User::where('id', $data['user_id'])->where('business_id', $business->id)->firstOrFail();

        $hours = 0.0;
        if (!empty($data['check_in_time']) && !empty($data['check_out_time'])) {
            try {
                $in  = Carbon::parse($data['attendance_date'] . ' ' . $data['check_in_time']);
                $out = Carbon::parse($data['attendance_date'] . ' ' . $data['check_out_time']);
                if ($out->gt($in)) {
                    $hours = round($in->diffInMinutes($out) / 60, 2);
                }
            } catch (\Throwable $e) {
            }
        }

        $att = EmployeeAttendance::updateOrCreate(
            [
                'business_id'     => $business->id,
                'user_id'         => $staff->id,
                'attendance_date' => $data['attendance_date'],
            ],
            [
                'status'          => $data['status'],
                'check_in_time'   => $data['check_in_time'] ?? null,
                'check_out_time'  => $data['check_out_time'] ?? null,
                'work_hours'      => $hours,
                'approval_status' => 'approved',
                'approved_by'     => $authUser->id,
                'approved_at'     => now(),
                'remarks'         => $data['remarks'] ?? null,
            ]
        );

        $msg = "Attendance recorded for {$staff->name} ({$data['attendance_date']}).";
        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg, 'attendance' => $att])
            : redirect()->route('payroll.index', ['tab' => 'attendance'])->with('success', $msg);
    }

    public function approveAttendance(Request $request, EmployeeAttendance $attendance)
    {
        $this->ensureTableExists();
        $authUser = $request->user('sanctum') ?: $request->user();
        $business = $authUser?->getOrResolveBusiness() ?? $authUser?->business;
        abort_unless($business && (int) $attendance->business_id === (int) $business->id, 403);

        $data = $request->validate([
            'approval_status' => 'required|in:approved,rejected',
            'admin_remarks'   => 'nullable|string|max:500',
        ]);

        $attendance->update([
            'approval_status' => $data['approval_status'],
            'approved_by'     => $authUser->id,
            'approved_at'     => now(),
            'admin_remarks'   => $data['admin_remarks'] ?? $attendance->admin_remarks,
        ]);

        $msg = 'Attendance ' . strtoupper($data['approval_status']) . '.';
        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg, 'attendance' => $attendance->fresh()])
            : redirect()->route('payroll.index', ['tab' => 'attendance'])->with('success', $msg);
    }
}
