<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentForm extends Model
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
        return $this->hasMany(AssessmentFormItem::class)->orderBy('sort_order');
    }

    public function ratingLevels()
    {
        return $this->hasMany(AssessmentFormRatingLevel::class)->orderBy('sort_order');
    }
}
