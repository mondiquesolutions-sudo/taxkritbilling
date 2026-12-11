<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceVisit extends Model
{
    use HasFactory;

    protected $table = 'service_visits';

    protected $fillable = [
        'business_id',
        'amc_contract_id',
        'party_id',
        'ticket_number',
        'service_date',
        'visit_type',
        'assigned_technician',
        'issue_description',
        'resolution_notes',
        'status',
        'cost',
    ];

    protected $casts = [
        'service_date' => 'date',
        'cost' => 'decimal:2',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function contract()
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }
}
