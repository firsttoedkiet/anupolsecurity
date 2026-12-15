<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalibrationHistory extends Model
{
    protected $fillable = [
        'parent_id',
        'department',
        'page_no',
        'equipment_type',
        'equipment_name',
        'rows',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'rows' => 'array',
    ];
}
