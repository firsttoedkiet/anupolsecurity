<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingAssignmentDepartment extends Model
{
    protected $table = 'training_assignment_departments';

    protected $fillable = [
        'training_assignment_id',
        'department_key',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TrainingAssignment::class, 'training_assignment_id');
    }
}
