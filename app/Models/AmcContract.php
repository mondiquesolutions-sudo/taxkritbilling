<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AmcContract extends Model
{
    use HasFactory;

    protected $table = 'amc_contracts';

    protected $fillable = [
        'business_id',
        'party_id',
        'contract_number',
        'title',
        'contract_type',
        'start_date',
        'end_date',
        'contract_value',
        'tax_amount',
        'total_amount',
        'payment_status',
        'billing_frequency',
        'visits_per_year',
        'visits_completed',
        'status',
        'terms_and_conditions',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'contract_value' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'visits_per_year' => 'integer',
        'visits_completed' => 'integer',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function visits()
    {
        return $this->hasMany(ServiceVisit::class, 'amc_contract_id');
    }

    public function getDaysRemainingAttribute()
    {
        return now()->diffInDays($this->end_date, false);
    }
}
