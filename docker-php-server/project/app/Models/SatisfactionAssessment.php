<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatisfactionAssessment extends Model
{
    protected $fillable = [
        'parent_id',
        'satisfaction_assessment_form_id',
        'client_id',
        'customer_name',
        'assessment_date',
        'total_score',
        'satisfaction_rate',
        'grade',
        'suggestions',
        'improvement_details',
        'signed_attachment',
        'signatory_signature',
        'created_by',
    ];

    protected $casts = [
        'assessment_date' => 'date',
        'satisfaction_rate' => 'decimal:2',
    ];

    public function form()
    {
        return $this->belongsTo(SatisfactionAssessmentForm::class, 'satisfaction_assessment_form_id');
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id', 'id');
    }

    public function getCustomerNameDisplayAttribute(): string
    {
        return $this->client ? $this->client->name : ($this->customer_name ?? '-');
    }

    public function results()
    {
        return $this->hasMany(SatisfactionAssessmentResult::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function calculateGrade(float $rate): ?string
    {
        if ($rate >= 80) return 'A';
        if ($rate >= 70) return 'B';
        if ($rate >= 60) return 'C';
        if ($rate >= 50) return 'D';
        return null;
    }
}
