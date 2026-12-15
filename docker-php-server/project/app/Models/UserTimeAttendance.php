<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserTimeAttendance extends Model
{
    protected $table = 'user_time_attendances';

    protected $fillable = [
        'parent_id',
        'user_id',
        'client_id',
        'location',
        'attendance_date',
        'time_start',
        'time_end',
        'notes',
        'check_in_photo',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_at',
        'check_out_photo',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_at',
        'generate_payroll',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'check_in_latitude' => 'float',
        'check_in_longitude' => 'float',
        'check_in_at' => 'datetime',
        'check_out_latitude' => 'float',
        'check_out_longitude' => 'float',
        'check_out_at' => 'datetime',
    ];

    public function user(): BelongsTo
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
}
