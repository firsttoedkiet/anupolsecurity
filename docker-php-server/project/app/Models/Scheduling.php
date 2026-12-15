<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Scheduling extends Model
{
    use HasFactory;
    protected $fillable = [
        'guard_id',
        'start_date',
        'end_date',
        'client',
        'location',
        'duty_time',
        'notes',
        'parent_id',
        'is_replacement',
        'replaced_guard_id',
        'replacement_assigned_at',
    ];

    protected $casts = [
        'is_replacement' => 'boolean',
        'replacement_assigned_at' => 'datetime',
    ];

    public function clients()
    {
        return $this->hasOne('App\Models\User', 'id', 'client');
    }
    public function guards()
    {
        return $this->hasOne('App\Models\User', 'id', 'guard_id');
    }

    public function dutys()
    {
        return $this->hasOne('App\Models\DutyTime', 'id', 'duty_time');
    }
    public function locationes()
    {
        return $this->hasOne('App\Models\ClientLocation', 'id', 'location');
    }
}
