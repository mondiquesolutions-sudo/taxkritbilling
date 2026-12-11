<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaUdin extends Model
{
    use HasFactory;

    protected $table = 'ca_udins';

    protected $fillable = [
        'ca_user_id',
        'ca_client_id',
        'udin_number',
        'document_type',
        'generated_date',
        'partner_name',
        'icai_reg_no',
        'status',
        'document_description',
    ];

    protected $casts = [
        'generated_date' => 'date',
    ];

    public function caUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ca_user_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(CaClient::class, 'ca_client_id');
    }
}
