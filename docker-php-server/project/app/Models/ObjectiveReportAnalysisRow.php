<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObjectiveReportAnalysisRow extends Model
{
    protected $fillable = [
        'objective_report_id',
        'sort_order',
        'root_cause_analysis',
        'corrective_action',
        'responsible_person',
        'target_completion_date',
        'actual_completion_date',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'target_completion_date' => 'date',
        'actual_completion_date' => 'date',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ObjectiveReport::class, 'objective_report_id');
    }
}
