<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeasureRiskLevel extends Model
{
    protected $fillable = [
        'parent_id',
        'organization_name',
        'survey_date',
        'surveyor_name',
        'total_score',
        'risk_percentage',
        'signed_attachment',
        'signatory_signature',
    ];

    protected $casts = [
        'survey_date' => 'date',
        'total_score' => 'decimal:2',
        'risk_percentage' => 'decimal:2',
    ];

    public function entries()
    {
        return $this->hasMany(MeasureRiskLevelEntry::class)->orderBy('sort_order');
    }
}
