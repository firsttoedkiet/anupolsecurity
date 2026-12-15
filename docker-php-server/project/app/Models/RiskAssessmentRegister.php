<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskAssessmentRegister extends Model
{
    protected $fillable = [
        'parent_id',
        'organization_unit',
        'prepared_reviewed_date',
        'revision_no',
        'year_be',
        'approver_name',
        'rows',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'prepared_reviewed_date' => 'date',
        'rows' => 'array',
    ];
}
