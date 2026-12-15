<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentResult extends Model
{
    protected $fillable = [
        'assessment_id',
        'assessment_form_item_id',
        'assessment_form_rating_level_id',
        'remarks',
    ];

    public function assessment()
    {
        return $this->belongsTo(Assessment::class);
    }

    public function assessmentFormItem()
    {
        return $this->belongsTo(AssessmentFormItem::class);
    }

    public function assessmentFormRatingLevel()
    {
        return $this->belongsTo(AssessmentFormRatingLevel::class);
    }
}
