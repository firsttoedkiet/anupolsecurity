<?php

namespace App\Models\Training;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingAttemptAnswer extends Model
{
    protected $table = 'training_attempt_answers';

    protected $fillable = [
        'training_attempt_id',
        'training_question_id',
        'answer_payload',
        'points_awarded',
        'graded_at',
        'graded_by',
    ];

    protected $casts = [
        'answer_payload' => 'array',
        'graded_at' => 'datetime',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(TrainingAttempt::class, 'training_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(TrainingQuestion::class, 'training_question_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
