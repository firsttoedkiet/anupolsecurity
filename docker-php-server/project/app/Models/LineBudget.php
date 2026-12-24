<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineBudget extends Model
{
    protected $fillable = [
        'parent_id',
        'monthly_limit',
        'warn_percent',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'monthly_limit' => 'integer',
        'warn_percent' => 'integer',
        'is_active' => 'boolean',
    ];
}
