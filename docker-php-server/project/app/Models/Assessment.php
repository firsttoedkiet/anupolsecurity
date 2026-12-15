<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    protected $fillable = [
        'parent_id',
        'assessment_form_id',
        'appraisee_id',
        'appraiser_id',
        'position',
        'assessment_date',
        'strengths',
        'weaknesses',
        'areas_for_development',
    ];

    protected $casts = [
        'assessment_date' => 'date',
    ];

    public function assessmentForm()
    {
        return $this->belongsTo(AssessmentForm::class);
    }

    public function appraisee()
    {
        return $this->belongsTo(User::class, 'appraisee_id');
    }

    public function appraiser()
    {
        return $this->belongsTo(User::class, 'appraiser_id');
    }

    public function results()
    {
        return $this->hasMany(AssessmentResult::class);
    }
}
