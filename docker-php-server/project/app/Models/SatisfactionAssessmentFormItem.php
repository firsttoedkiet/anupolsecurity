<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatisfactionAssessmentFormItem extends Model
{
    protected $fillable = [
        'satisfaction_assessment_form_id',
        'sort_order',
        'title',
        'title_en',
    ];
}
