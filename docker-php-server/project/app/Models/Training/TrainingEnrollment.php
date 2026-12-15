<?php

namespace App\Models\Training;

use App\Casts\ContentProgressCast;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingEnrollment extends Model
{
    public const STATUS_NOT_STARTED = 'not_started';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_PASSED = 'passed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';

    protected $table = 'training_enrollments';

    protected $fillable = [
        'parent_id',
        'training_course_id',
        'user_id',
        'recurrence_period',
        'status',
        'expires_at',
        'content_progress',
        'last_attempt_id',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'content_progress' => ContentProgressCast::class,
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TrainingAttempt::class, 'training_enrollment_id');
    }

    public function lastAttempt(): BelongsTo
    {
        return $this->belongsTo(TrainingAttempt::class, 'last_attempt_id');
    }
}
