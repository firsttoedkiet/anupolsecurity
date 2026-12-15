<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingQuestion extends Model
{
    use SoftDeletes;

    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';
    public const TYPE_MULTIPLE_SELECT = 'multiple_select';
    public const TYPE_TRUE_FALSE = 'true_false';
    public const TYPE_TEXT = 'text';

    public const TEXT_GRADING_AUTO = 'auto';
    public const TEXT_GRADING_MANUAL = 'manual';

    protected $table = 'training_questions';

    protected $fillable = [
        'training_course_id',
        'sort_order',
        'type',
        'question_text',
        'points',
        'text_grading_mode',
        'correct_answer',
        'case_sensitive',
    ];

    protected $casts = [
        'case_sensitive' => 'boolean',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(TrainingQuestionOption::class, 'training_question_id')->orderBy('sort_order');
    }
}
