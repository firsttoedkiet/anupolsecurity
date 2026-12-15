<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatrolWorkVisit extends Model
{
    protected $table = 'patrol_work_visits';

    protected $fillable = [
        'parent_id',
        'user_id',
        'client_location_id',
        'check_in_at',
        'check_out_at',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_photo',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_photo',
        'notes',
        'generate_payroll',
    ];

    protected $casts = [
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'check_in_latitude' => 'float',
        'check_in_longitude' => 'float',
        'check_out_latitude' => 'float',
        'check_out_longitude' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function clientLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }
}
