<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonnelRequest extends Model
{
    protected $table = 'personnel_requests';

    protected $fillable = [
        'parent_id',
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
        'purposes' => 'array',
        'qualifications' => 'array',
        'responsibilities' => 'array',
    ];
}
