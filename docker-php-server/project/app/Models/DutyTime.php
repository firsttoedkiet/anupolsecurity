<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DutyTime extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'company',
        'average_hour_per_day',
        'parent_id',
        'notes',
    ];
    public static $days = [
        ''=>'Select Day',
        'Monday'=>'Monday',
        'Tuesday'=>'Tuesday',
        'Wednesday'=>'Wednesday',
        'Thursday'=>'Thursday',
        'Friday'=>'Friday',
        'Saturday'=>'Saturday',
        'Sunday'=>'Sunday',
    ];

    public function workingTime()
    {
        return $this->hasMany('App\Models\DutyWorkingTime', 'duty_time_id', 'id');
    }

}
