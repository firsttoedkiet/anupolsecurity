<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetHandover extends Model
{
    protected $fillable = [
        'parent_id',
        'customer_name',
        'cancellation_date',
        'cancellation_time',
        'employee_name',
        'employee_position',
        'company_name',
        'department_unit',
        'receiver_officer_name',
        'receiver_officer_position',
        'disclaimer_company_name',
        'employer_rep_name',
        'employer_rep_position',
        'employer_rep_date',
        'contractor_rep_name',
        'contractor_rep_position',
        'contractor_rep_date',
        'additional_notes',
    ];

    protected $casts = [
        'cancellation_date' => 'date',
        'employer_rep_date' => 'date',
        'contractor_rep_date' => 'date',
    ];
}
