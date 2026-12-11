<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaTask extends Model
{
    use HasFactory;

    protected $table = 'ca_tasks';

    protected $fillable = [
        'ca_user_id',
        'ca_client_id',
        'title',
        'category',
        'priority',
        'status',
        'assigned_to',
        'due_date',
        'description',
    ];

    protected $casts = [
        'due_date' => 'date',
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
