<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class PersonnelRequest extends Model
{
    use AuditableChanges, Voidable;

    protected $table = 'personnel_requests';

    protected $fillable = [
        'parent_id',
        'client_id',
        'client_location_id',
        'security_employment_contract_id',
        'site_survey_info_id',
        'shift_info',
        'wage_rate',
        'status',
        'document_date',
        'requester_first_name',
        'requester_last_name',
        'requester_position',
        'requester_department',
        'qty_security_guard_male',
        'qty_security_guard_female',
        'required_date',
        'purposes',
        'qualifications',
        'responsibilities',
        'hr_comment',
        'director_comment',
        'requester_signature',
        'hr_signature',
        'director_signature',
    ];

    protected $casts = [
        'document_date' => 'date',
        'required_date' => 'date',
        'qty_security_guard_male' => 'integer',
        'qty_security_guard_female' => 'integer',
        'wage_rate' => 'decimal:2',
        'purposes' => 'array',
        'qualifications' => 'array',
        'responsibilities' => 'array',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function clientLocation()
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }
}
