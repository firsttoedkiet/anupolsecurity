<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentFormRatingLevel extends Model
{
    protected $table = 'assessment_form_rating_levels';

    protected $fillable = [
        'assessment_form_id',
        'sort_order',
        'name',
        'name_en',
        'score',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'score' => 'integer',
    ];

    public function assessmentForm()
    {
        return $this->belongsTo(AssessmentForm::class);
    }
}
