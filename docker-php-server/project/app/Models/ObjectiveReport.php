<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObjectiveReport extends Model
{
    protected $fillable = [
        'parent_id',
        'quality_objective',
        'department',
        'indicator_1',
        'target_1',
        'indicator_2',
        'target_2',
        'chart_source_sort_order',
    ];

    protected $casts = [
        'chart_source_sort_order' => 'integer',
    ];

    public function performanceRows(): HasMany
    {
        return $this->hasMany(ObjectiveReportPerformanceRow::class)->orderBy('sort_order')->orderBy('id');
    }

    public function analysisRows(): HasMany
    {
        return $this->hasMany(ObjectiveReportAnalysisRow::class)->orderBy('sort_order')->orderBy('id');
    }

    public function chartPerformanceRow(): ?ObjectiveReportPerformanceRow
    {
        $rows = $this->relationLoaded('performanceRows')
            ? $this->performanceRows
            : $this->performanceRows()->get();

        $match = $rows->firstWhere('sort_order', $this->chart_source_sort_order);

        return $match ?? $rows->first();
    }
}
