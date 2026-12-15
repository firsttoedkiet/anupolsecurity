<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CorrectiveActionRequestLog extends Model
{
    protected $fillable = [
        'parent_id',
        'car_no',
        'car_issue_date',
        'car_issuer',
        'details',
        'car_recipient',
        'department',
        'car_target_closure_date',
        'is_closed',
        'remarks',
    ];

    protected $casts = [
        'car_issue_date' => 'date',
        'car_target_closure_date' => 'date',
        'is_closed' => 'boolean',
    ];
}
