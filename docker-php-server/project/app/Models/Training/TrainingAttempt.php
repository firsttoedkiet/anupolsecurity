<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingAttempt extends Model
{
    public const STATE_IN_PROGRESS = 'in_progress';
    public const STATE_SUBMITTED = 'submitted';
    public const STATE_PENDING_MANUAL = 'pending_manual_grading';
    public const STATE_GRADED = 'graded';

    protected $table = 'training_attempts';

    protected $fillable = [
        'training_enrollment_id',
        'attempt_no',
        'started_at',
        'submitted_at',
        'time_spent_seconds',
        'score_percent',
        'score_awarded',
        'score_max',
        'passed',
        'state',
        'snapshot',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'passed' => 'boolean',
        'snapshot' => 'array',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(TrainingEnrollment::class, 'training_enrollment_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(TrainingAttemptAnswer::class, 'training_attempt_id');
    }
}
