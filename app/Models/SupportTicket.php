<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SupportTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'business_id',
        'user_id',
        'subject',
        'category',
        'priority',
        'status',
        'description',
        'resolution_notes',
        'attachment_path',
        'replies',
        'last_replied_at',
    ];

    protected static function booted()
    {
        static::creating(function (SupportTicket $ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = 'TCK-' . strtoupper(Str::random(3)) . '-' . rand(1000, 9999);
            }
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'open'        => 'bg-amber-100 text-amber-800 border-amber-200',
            'in_progress' => 'bg-blue-100 text-blue-800 border-blue-200',
            'resolved'    => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'closed'      => 'bg-slate-100 text-slate-800 border-slate-200',
            default       => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }

    public function getPriorityBadgeAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => 'bg-rose-100 text-rose-700',
            'high'   => 'bg-orange-100 text-orange-700',
            'medium' => 'bg-yellow-100 text-yellow-700',
            'low'    => 'bg-slate-100 text-slate-600',
            default  => 'bg-slate-100 text-slate-600',
        };
    }
}
