<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObjectiveReportPerformanceRow extends Model
{
    protected $fillable = [
        'objective_report_id',
        'sort_order',
        'item_label',
        'month_01',
        'month_02',
        'month_03',
        'month_04',
        'month_05',
        'month_06',
        'month_07',
        'month_08',
        'month_09',
        'month_10',
        'month_11',
        'month_12',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'month_01' => 'decimal:2',
        'month_02' => 'decimal:2',
        'month_03' => 'decimal:2',
        'month_04' => 'decimal:2',
        'month_05' => 'decimal:2',
        'month_06' => 'decimal:2',
        'month_07' => 'decimal:2',
        'month_08' => 'decimal:2',
        'month_09' => 'decimal:2',
        'month_10' => 'decimal:2',
        'month_11' => 'decimal:2',
        'month_12' => 'decimal:2',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ObjectiveReport::class, 'objective_report_id');
    }

    /**
     * @return list<float|null>
     */
    public function monthValues(): array
    {
        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $key = sprintf('month_%02d', $m);
            $v = $this->{$key};
            $out[] = $v === null ? null : (float) $v;
        }

        return $out;
    }

    public function averageNonNullMonths(): ?float
    {
        $vals = array_values(array_filter($this->monthValues(), static fn ($v) => $v !== null));
        if ($vals === []) {
            return null;
        }

        return round(array_sum($vals) / count($vals), 2);
    }
}
