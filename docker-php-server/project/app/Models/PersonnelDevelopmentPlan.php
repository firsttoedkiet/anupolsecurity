<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonnelDevelopmentPlan extends Model
{
    public const MONTH_COUNT = 12;

    protected $fillable = [
        'parent_id',
        'plan_year',
        'revision_no',
        'revision_date',
        'hr_approver_name',
        'hr_approval_date',
        'md_approver_name',
        'md_approval_date',
        'rows',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'revision_date' => 'date',
        'hr_approval_date' => 'date',
        'md_approval_date' => 'date',
        'rows' => 'array',
    ];
}
