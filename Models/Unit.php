<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'name', 'short_name', 'uqc_code', 'allow_decimal',
    ];

    protected $casts = [
        'allow_decimal' => 'boolean',
    ];
}
