<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'client_id',
        'address',
        'tax_id',
        'latitude',
        'longitude',
        'contract_start_date',
        'contract_end_date',
        'contract_status',
        'contract_notes',
        'parent_id',
        'parameter_zone_id',
    ];

    public static $contract_status = [
        'Pending' => 'Pending',
        'Runing' => 'Runing',
        'Completed' => 'Completed',
    ];
    public function location()
    {
        return $this->hasMany('App\Models\ClientLocation', 'client_id', 'id');
    }

    public function users()
    {
        return $this->hasOne('App\Models\User','id','user_id');
    }

    public function parameterZone()
    {
        return $this->belongsTo(ParameterZone::class, 'parameter_zone_id');
    }
}
