<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaCmaReport extends Model
{
    use HasFactory;

    protected $table = 'ca_cma_reports';

    protected $fillable = [
        'ca_user_id',
        'ca_client_id',
        'company_name',
        'constitution',
        'proposed_wc_limit',
        'currency_unit',
        'years_json',
        'data_json',
        'file_path',
        'status',
        'notes',
    ];

    protected $casts = [
        'years_json'        => 'array',
        'data_json'         => 'array',
        'proposed_wc_limit' => 'decimal:2',
    ];

    public function caUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ca_user_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(CaClient::class, 'ca_client_id');
    }

    public function getFormattedWcLimitAttribute(): string
    {
        return '₹ ' . number_format((float)$this->proposed_wc_limit, 2);
    }
}
