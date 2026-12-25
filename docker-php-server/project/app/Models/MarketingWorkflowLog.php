<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingWorkflowLog extends Model
{
    protected $table = 'marketing_workflow_logs';

    protected $fillable = [
        'parent_id',
        'subject_type',
        'subject_id',
        'action',
        'from_status',
        'to_status',
        'note',
        'actor_id',
        'actor_name',
        'actor_role',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopeForSubject($query, string $subjectType, int $subjectId)
    {
        return $query->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->orderByDesc('id');
    }
}
