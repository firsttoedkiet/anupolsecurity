<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditChecklistResponse extends Model
{
    protected $fillable = [
        'audit_checklist_id',
        'audit_checklist_question_id',
        'snapshot_section',
        'snapshot_code',
        'snapshot_text',
        'snapshot_sort_order',
        'result',
        'remarks',
    ];

    protected $casts = [
        'snapshot_sort_order' => 'integer',
    ];

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(AuditChecklist::class, 'audit_checklist_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(AuditChecklistQuestion::class, 'audit_checklist_question_id');
    }
}
