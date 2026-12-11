<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaDocument extends Model
{
    use HasFactory;

    protected $table = 'ca_documents';

    protected $fillable = [
        'ca_user_id',
        'ca_client_id',
        'document_name',
        'document_type',
        'file_path',
        'file_size',
        'mime_type',
        'extracted_data',
        'analysis_result',
        'risk_level',
        'ai_provider_used',
        'status',
    ];

    protected $casts = [
        'extracted_data'  => 'array',
        'analysis_result' => 'array',
        'file_size'       => 'integer',
    ];

    public function caUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ca_user_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(CaClient::class, 'ca_client_id');
    }

    public function getFormattedFileSizeAttribute(): string
    {
        if (!$this->file_size) return '0 KB';
        if ($this->file_size >= 1048576) {
            return round($this->file_size / 1048576, 2) . ' MB';
        }
        return round($this->file_size / 1024, 1) . ' KB';
    }

    public function getRiskBadgeClassAttribute(): string
    {
        return match ($this->risk_level) {
            'verified' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            'low'      => 'bg-blue-500/10 text-blue-400 border-blue-500/30',
            'medium'   => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
            'high'     => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            default    => 'bg-slate-500/10 text-slate-400 border-slate-500/30',
        };
    }
}
