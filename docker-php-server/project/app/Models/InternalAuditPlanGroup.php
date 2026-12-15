<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternalAuditPlanGroup extends Model
{
    protected $fillable = [
        'internal_audit_plan_id',
        'sort_order',
        'remarks',
    ];

    /** @return BelongsTo<InternalAuditPlan, InternalAuditPlanGroup> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(InternalAuditPlan::class, 'internal_audit_plan_id');
    }

    /** @return HasMany<InternalAuditPlanRow, InternalAuditPlanGroup> */
    public function rows(): HasMany
    {
        return $this->hasMany(InternalAuditPlanRow::class, 'internal_audit_plan_group_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
