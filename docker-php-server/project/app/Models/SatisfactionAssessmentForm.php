<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SatisfactionAssessmentForm extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'parent_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(SatisfactionAssessmentFormItem::class)->orderBy('sort_order');
    }

    public function ratingLevels()
    {
        return $this->hasMany(SatisfactionAssessmentFormRatingLevel::class)->orderBy('sort_order');
    }

    public function assessments()
    {
        return $this->hasMany(SatisfactionAssessment::class, 'satisfaction_assessment_form_id');
    }

    public function getMaxScoreAttribute()
    {
        $itemCount = $this->items()->count();
        $maxLevelScore = $this->ratingLevels()->max('score') ?: 4;
        return $itemCount * $maxLevelScore;
    }
}
