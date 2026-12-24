<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModelAudit extends Model
{
    protected $fillable = [
        'table_name',
        'record_id',
        'event',
        'user_id',
        'parent_id',
        'before',
        'after',
        'reason',
        'ip_address',
    ];

    protected $casts = [
        'record_id' => 'integer',
        'user_id' => 'integer',
        'parent_id' => 'integer',
        'before' => 'array',
        'after' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
