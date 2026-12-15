<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckInRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'check_in_location_id',
        'user_id',
        'check_in_date',
        'check_in_time',
        'latitude',
        'longitude',
        'notes',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'check_in_date' => 'date',
    ];

    public function checkInLocation()
    {
        return $this->belongsTo(CheckInLocation::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
