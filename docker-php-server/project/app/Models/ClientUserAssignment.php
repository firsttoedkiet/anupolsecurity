<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientUserAssignment extends Model
{
    protected $fillable = [
        'parent_id',
        'user_id',
        'client_id',
        'start_date',
        'end_date',
        'location',
        'duty_time',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function assigneeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function clientLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class, 'location');
    }

    public function dutys(): BelongsTo
    {
        return $this->belongsTo(DutyTime::class, 'duty_time');
    }
}
