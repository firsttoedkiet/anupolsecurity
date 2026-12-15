<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternalAuditSchedule extends Model
{
    public const AUDIT_TYPE_ANNUAL_PLAN = 'annual_plan';

    public const AUDIT_TYPE_SPECIAL = 'special_audit';

    protected $fillable = [
        'parent_id',
        'audit_type',
        'prepared_by',
        'prepared_date',
        'approved_by',
        'approval_date',
        'schedule_rows',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'prepared_date' => 'date',
        'approval_date' => 'date',
        'schedule_rows' => 'array',
    ];
}
