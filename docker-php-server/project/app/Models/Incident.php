<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    use HasFactory;
    protected $fillable=[
        'name',
        'client_id',
        'reporter_institution_name',
        'reporter_address',
        'reporter_phone_number',
        'incident_location',
        'date_time',
        'guard_id',
        'age',
        'gender',
        'phone_number',
        'incident_no',
        'incident_occurred_reason',
        'incident_occurred_place',
        'occupation',
        'injury_or_damage_note',
        'conversion_with_person',
        'severity',
        'incident_photos',
        'parent_id',
    ];
    public static $gender = [
        'Male' => 'Male',
        'Female' => 'Female',
    ];

    public function clients()
    {
        return $this->hasOne('App\Models\User', 'id', 'client_id');
    }
    public function guards()
    {
        return $this->hasOne('App\Models\User', 'id', 'guard_id');
    }
}
