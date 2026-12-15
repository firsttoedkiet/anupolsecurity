<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardInspectionReportRow extends Model
{
    protected $fillable = [
        'guard_inspection_report_id',
        'sort_order',
        'unit_name',
        'time_in',
        'time_out',
        'guard_names',
        'check_hair',
        'check_uniform',
        'check_unit_equipment',
        'check_duties',
        'guard_signature',
        'guard_signature_paths',
        'attachment_path',
    ];

    protected $casts = [
        'guard_signature_paths' => 'array',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(GuardInspectionReport::class, 'guard_inspection_report_id');
    }
}
