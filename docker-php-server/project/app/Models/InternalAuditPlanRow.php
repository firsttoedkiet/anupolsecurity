<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalAuditPlanRow extends Model
{
    public const KIND_PLAN = 'plan';

    public const KIND_EXEC = 'exec';

    protected $fillable = [
        'internal_audit_plan_group_id',
        'row_kind',
        'sort_order',
        'department_area',
        'months',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'months' => 'array',
    ];

    /** @return BelongsTo<InternalAuditPlanGroup, InternalAuditPlanRow> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(InternalAuditPlanGroup::class, 'internal_audit_plan_group_id');
    }
}
