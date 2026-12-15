<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatisfactionAssessmentFormRatingLevel extends Model
{
    protected $fillable = [
        'satisfaction_assessment_form_id',
        'sort_order',
        'name',
        'name_en',
        'score',
    ];
}
