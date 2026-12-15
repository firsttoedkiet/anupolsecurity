<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentFormItem extends Model
{
    protected $fillable = [
        'assessment_form_id',
        'sort_order',
        'title',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function assessmentForm()
    {
        return $this->belongsTo(AssessmentForm::class);
    }
}
