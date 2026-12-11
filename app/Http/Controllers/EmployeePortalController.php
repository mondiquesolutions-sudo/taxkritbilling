<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeave;
use App\Models\PayrollRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EmployeePortalController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403, 'No authorized business account linked.');

        // Ensure HR tables exist via PayrollController helper
        app(PayrollController::class)->index($request);

        $today = now()->toDateString();
        $todayAttendance = EmployeeAttendance::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        $attendances = EmployeeAttendance::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->orderByDesc('attendance_date')
            ->limit(31)
            ->get();

        $leaves = EmployeeLeave::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $payslips = PayrollRecord::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->orderByDesc('pay_month')
            ->limit(24)
            ->get();

        $stats = [
            'present_this_month' => $attendances->filter(fn($a) => $a->attendance_date?->format('Y-m') === now()->format('Y-m') && $a->status === 'present')->count(),
            'approved_leaves'    => (float) $leaves->where('status', 'approved')->sum('total_days'),
            'pending_leaves'     => $leaves->where('status', 'pending')->count(),
            'latest_net_salary'  => (float) ($payslips->first()?->net_salary ?? ($user->permissions_json['salary'] ?? 0)),
        ];

        return view('employee-portal.index', compact(
            'user',
            'business',
            'todayAttendance',
            'attendances',
            'leaves',
            'payslips',
            'stats'
        ));
    }

    public function checkIn(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403);

        $today = now()->toDateString();
        $nowTime = now()->format('H:i');

        $existing = EmployeeAttendance::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        if ($existing && $existing->check_in_time) {
            return back()->with('info', "Already checked in today at {$existing->check_in_time}.");
        }

        EmployeeAttendance::updateOrCreate(
            [
                'business_id'     => $business->id,
                'user_id'         => $user->id,
                'attendance_date' => $today,
            ],
            [
                'check_in_time'   => $nowTime,
                'status'          => 'present',
                'approval_status' => 'pending',
                'remarks'         => $request->input('remarks', 'Self Check-In via Employee Portal'),
            ]
        );

        $msg = "Checked in at {$nowTime}. Sent for manager/admin approval.";
        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function checkOut(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403);

        $today = now()->toDateString();
        $nowTime = now()->format('H:i');

        $att = EmployeeAttendance::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        if (!$att || !$att->check_in_time) {
            $err = 'Please check in first before checking out.';
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $err], 422)
                : back()->with('error', $err);
        }

        $hours = 0.0;
        try {
            $in = Carbon::parse($today . ' ' . $att->check_in_time);
            $out = Carbon::parse($today . ' ' . $nowTime);
            if ($out->gt($in)) {
                $hours = round($in->diffInMinutes($out) / 60, 2);
            }
        } catch (\Throwable $e) {
        }

        $att->update([
            'check_out_time' => $nowTime,
            'work_hours'     => $hours,
            'remarks'        => $request->input('remarks') ?: $att->remarks,
        ]);

        $msg = "Checked out at {$nowTime} ({$hours} hrs logged).";
        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function applyLeave(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403);

        $data = $request->validate([
            'leave_type' => 'required|in:casual,sick,earned,unpaid,other',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'reason'     => 'required|string|max:500',
        ]);

        $days = Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;

        EmployeeLeave::create([
            'business_id' => $business->id,
            'user_id'     => $user->id,
            'leave_type'  => $data['leave_type'],
            'start_date'  => $data['start_date'],
            'end_date'    => $data['end_date'],
            'total_days'  => $days,
            'reason'      => $data['reason'],
            'status'      => 'pending',
        ]);

        $msg = "Leave application ({$days} day(s)) submitted for approval.";
        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function apiIndex(Request $request)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business) {
            return response()->json(['status' => 'error', 'message' => 'Business not found'], 404);
        }

        // Ensure HR tables exist
        app(PayrollController::class)->apiIndex($request);

        $today = now()->toDateString();
        $todayAtt = EmployeeAttendance::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        $attendances = EmployeeAttendance::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->orderByDesc('attendance_date')
            ->limit(31)
            ->get()
            ->map(fn($a) => [
                'id'              => $a->id,
                'attendance_date' => $a->attendance_date?->toDateString(),
                'check_in_time'   => $a->check_in_time,
                'check_out_time'  => $a->check_out_time,
                'work_hours'      => (float) $a->work_hours,
                'status'          => $a->status,
                'approval_status' => $a->approval_status,
                'remarks'         => $a->admin_remarks ?: $a->remarks,
            ])->values();

        $leaves = EmployeeLeave::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn($l) => [
                'id'            => $l->id,
                'leave_type'    => $l->leave_type,
                'start_date'    => $l->start_date?->toDateString(),
                'end_date'      => $l->end_date?->toDateString(),
                'total_days'    => (float) $l->total_days,
                'reason'        => $l->reason,
                'status'        => $l->status,
                'admin_remarks' => $l->admin_remarks,
            ])->values();

        $payslips = PayrollRecord::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->orderByDesc('pay_month')
            ->limit(24)
            ->get()
            ->map(fn($r) => [
                'id'               => $r->id,
                'pay_month'        => $r->pay_month,
                'working_days'     => $r->working_days,
                'present_days'     => $r->present_days,
                'basic_salary'     => (float) $r->basic_salary,
                'hra'              => (float) $r->hra,
                'allowances'       => (float) $r->allowances,
                'gross_salary'     => (float) $r->gross_salary,
                'pf_deduction'     => (float) $r->pf_deduction,
                'esi_deduction'    => (float) $r->esi_deduction,
                'professional_tax' => (float) $r->professional_tax,
                'tds_deduction'    => (float) $r->tds_deduction,
                'total_deductions' => (float) $r->total_deductions,
                'net_salary'       => (float) $r->net_salary,
                'payment_status'   => $r->payment_status,
            ])->values();

        return response()->json([
            'status'           => 'success',
            'today_attendance' => $todayAtt ? [
                'id'              => $todayAtt->id,
                'attendance_date' => $todayAtt->attendance_date?->toDateString(),
                'check_in_time'   => $todayAtt->check_in_time,
                'check_out_time'  => $todayAtt->check_out_time,
                'work_hours'      => (float) $todayAtt->work_hours,
                'status'          => $todayAtt->status,
                'approval_status' => $todayAtt->approval_status,
            ] : null,
            'stats' => [
                'present_this_month' => $attendances->filter(fn($a) => str_starts_with((string) $a['attendance_date'], now()->format('Y-m')) && $a['status'] === 'present')->count(),
                'approved_leaves'    => (float) $leaves->where('status', 'approved')->sum('total_days'),
                'pending_leaves'     => $leaves->where('status', 'pending')->count(),
                'latest_net_salary'  => (float) ($payslips->first()['net_salary'] ?? ($user->permissions_json['salary'] ?? 0)),
            ],
            'attendances' => $attendances,
            'leaves'      => $leaves,
            'payslips'    => $payslips,
        ]);
    }
}
