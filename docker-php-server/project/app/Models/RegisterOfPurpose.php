<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegisterOfPurpose extends Model
{
    protected $fillable = [
        'parent_id',
        'sort_order',
        'policy_objective_risk',
        'kpi_indicator',
        'target',
        'measurement_period',
        'responsible_department',
        'action_plan',
        'performance',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];
}
