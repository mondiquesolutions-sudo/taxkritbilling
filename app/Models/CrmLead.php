<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmLead extends Model
{
    use HasFactory;

    protected $table = 'crm_leads';

    protected $fillable = [
        'business_id',
        'party_id',
        'lead_name',
        'company_name',
        'email',
        'phone',
        'lead_source',
        'stage',
        'priority',
        'estimated_value',
        'expected_close_date',
        'assigned_to',
        'notes',
        'lost_reason',
    ];

    protected $casts = [
        'estimated_value' => 'decimal:2',
        'expected_close_date' => 'date',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function activities()
    {
        return $this->hasMany(CrmActivity::class, 'crm_lead_id')->latest();
    }
}
