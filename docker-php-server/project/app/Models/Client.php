<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory, AuditableChanges, Voidable;
    protected $fillable = [
        'user_id',
        'client_id',
        'address',
        'tax_id',
        'contact_person',
        'contact_phone',
        'authorized_signatory_name',
        'authorized_signatory_title',
        'billing_day',
        'billing_cycle',
        'billing_condition',
        'latitude',
        'longitude',
        'contract_start_date',
        'contract_end_date',
        'contract_status',
        'contract_notes',
        'parent_id',
        'parameter_zone_id',
    ];

    protected $casts = [
        'billing_day' => 'integer',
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

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parameterZone()
    {
        return $this->belongsTo(ParameterZone::class, 'parameter_zone_id');
    }

    public function securityEmploymentContracts()
    {
        return $this->hasMany(SecurityEmploymentContract::class, 'client_id', 'id');
    }

    public function personnelRequests()
    {
        return $this->hasMany(PersonnelRequest::class, 'client_id', 'id');
    }

    public function siteSurveyInfos()
    {
        return $this->hasMany(SiteSurveyInfo::class, 'client_id', 'id');
    }
}
