<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingAssignment extends Model
{
    public const TYPE_ALL = 'all';
    public const TYPE_USERS = 'users';
    public const TYPE_ROLES = 'roles';
    public const TYPE_DEPARTMENTS = 'departments';

    protected $table = 'training_assignments';

    protected $fillable = [
        'training_course_id',
        'assignment_type',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(TrainingAssignmentUser::class, 'training_assignment_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(TrainingAssignmentRole::class, 'training_assignment_id');
    }

    public function departments(): HasMany
    {
        return $this->hasMany(TrainingAssignmentDepartment::class, 'training_assignment_id');
    }
}
