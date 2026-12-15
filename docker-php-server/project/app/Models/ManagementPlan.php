<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManagementPlan extends Model
{
    protected $fillable = [
        'parent_id',
        'cat_quality_policy',
        'cat_risk_management',
        'cat_change_support',
        'objective',
        'department_unit',
        'indicator_1',
        'indicator_2',
        'goal_1',
        'goal_2',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'cat_quality_policy' => 'boolean',
        'cat_risk_management' => 'boolean',
        'cat_change_support' => 'boolean',
    ];

    /** @return HasMany<ManagementPlanTask, ManagementPlan> */
    public function tasks(): HasMany
    {
        return $this->hasMany(ManagementPlanTask::class)->orderBy('sort_order')->orderBy('id');
    }
}
