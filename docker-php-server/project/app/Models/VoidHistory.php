<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class VoidHistory extends Model
{
    protected $fillable = [
        'voidable_type',
        'voidable_id',
        'action',
        'reason',
        'user_id',
        'parent_id',
        'ip_address',
    ];

    protected $casts = [
        'voidable_id' => 'integer',
        'user_id' => 'integer',
        'parent_id' => 'integer',
    ];

    public function voidable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
