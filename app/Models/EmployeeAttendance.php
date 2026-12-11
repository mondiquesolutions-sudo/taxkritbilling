<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'user_id',
        'attendance_date',
        'check_in_time',
        'check_out_time',
        'work_hours',
        'status',
        'approval_status',
        'approved_by',
        'approved_at',
        'remarks',
        'admin_remarks',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'work_hours'      => 'decimal:2',
        'approved_at'     => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
