<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManagementPlanTask extends Model
{
    protected $fillable = [
        'management_plan_id',
        'sort_order',
        'action_methods',
        'responsible_person',
        'budget',
        'timeline',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'timeline' => 'array',
    ];

    /** @return BelongsTo<ManagementPlan, ManagementPlanTask> */
    public function managementPlan(): BelongsTo
    {
        return $this->belongsTo(ManagementPlan::class);
    }
}
