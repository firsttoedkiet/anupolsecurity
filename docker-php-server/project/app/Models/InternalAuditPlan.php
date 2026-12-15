<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternalAuditPlan extends Model
{
    protected $fillable = [
        'parent_id',
        'fiscal_year_be',
        'prepared_date_display',
        'approved_date_display',
    ];

    /** @return HasMany<InternalAuditPlanGroup, InternalAuditPlan> */
    public function groups(): HasMany
    {
        return $this->hasMany(InternalAuditPlanGroup::class)->orderBy('sort_order')->orderBy('id');
    }
}
