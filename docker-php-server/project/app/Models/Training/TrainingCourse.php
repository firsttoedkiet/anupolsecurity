<?php

namespace App\Models\Training;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingCourse extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_INACTIVE = 'inactive';

    public const RECURRENCE_ONCE = 'once';
    public const RECURRENCE_MONTHLY = 'monthly';
    public const RECURRENCE_YEARLY = 'yearly';

    protected $table = 'training_courses';

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'description',
        'category',
        'passing_score',
        'time_limit_minutes',
        'max_attempts',
        'available_from',
        'available_until',
        'training_expires_after_days',
        'recurrence',
        'randomize_questions',
        'randomize_options',
        'show_result_immediately',
        'require_content_complete_before_exam',
        'status',
        'created_by',
    ];

    protected $casts = [
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'randomize_questions' => 'boolean',
        'randomize_options' => 'boolean',
        'show_result_immediately' => 'boolean',
        'require_content_complete_before_exam' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function contents(): HasMany
    {
        return $this->hasMany(TrainingContent::class, 'training_course_id')->orderBy('sort_order');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(TrainingQuestion::class, 'training_course_id')->orderBy('sort_order');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(TrainingAssignment::class, 'training_course_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(TrainingEnrollment::class, 'training_course_id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
