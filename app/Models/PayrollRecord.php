<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRecord extends Model
{
    protected $fillable = [
        'business_id',
        'user_id',
        'pay_month',
        'working_days',
        'present_days',
        'leave_days',
        'basic_salary',
        'hra',
        'allowances',
        'bonus',
        'gross_salary',
        'pf_deduction',
        'esi_deduction',
        'professional_tax',
        'tds_deduction',
        'advance_deduction',
        'total_deductions',
        'net_salary',
        'payment_status',
        'payment_mode',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'working_days'      => 'integer',
        'present_days'      => 'float',
        'leave_days'        => 'float',
        'basic_salary'      => 'float',
        'hra'               => 'float',
        'allowances'        => 'float',
        'bonus'             => 'float',
        'gross_salary'      => 'float',
        'pf_deduction'      => 'float',
        'esi_deduction'     => 'float',
        'professional_tax'  => 'float',
        'tds_deduction'     => 'float',
        'advance_deduction' => 'float',
        'total_deductions'  => 'float',
        'net_salary'        => 'float',
        'paid_at'           => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
