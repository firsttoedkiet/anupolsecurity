<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpotCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'guard_id',
        'attendance_id',
        'client_location_id',
        'sub_site_index',
        'checked_at',
        'status',
        'notes',
        'photo',
        'parent_id',
    ];

    /** ค่าที่ใช้ได้: normal = ปกติ, abnormal = ผิดปกติ */
    public const STATUS_NORMAL = 'normal';
    public const STATUS_ABNORMAL = 'abnormal';

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_id');
    }

    public function attendance()
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }

    public function clientLocation()
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }
}
