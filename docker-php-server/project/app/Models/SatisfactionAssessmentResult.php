<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatisfactionAssessmentResult extends Model
{
    protected $fillable = [
        'satisfaction_assessment_id',
        'satisfaction_assessment_form_item_id',
        'satisfaction_assessment_form_rating_level_id',
        'score',
        'remarks',
    ];

    public function formItem()
    {
        return $this->belongsTo(SatisfactionAssessmentFormItem::class, 'satisfaction_assessment_form_item_id');
    }

    public function ratingLevel()
    {
        return $this->belongsTo(SatisfactionAssessmentFormRatingLevel::class, 'satisfaction_assessment_form_rating_level_id');
    }
}
