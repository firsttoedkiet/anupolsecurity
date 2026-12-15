<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeasureRiskLevelEntry extends Model
{
    protected $fillable = [
        'measure_risk_level_id',
        'sort_order',
        'topic_group',
        'topic_number',
        'topic_label',
        'item_type',
        'score',
    ];

    public function measureRiskLevel()
    {
        return $this->belongsTo(MeasureRiskLevel::class);
    }
}
