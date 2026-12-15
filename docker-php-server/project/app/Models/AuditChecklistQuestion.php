<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditChecklistQuestion extends Model
{
    protected $fillable = [
        'parent_id',
        'unit_scope',
        'section_name',
        'question_code',
        'question_text',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function responses(): HasMany
    {
        return $this->hasMany(AuditChecklistResponse::class, 'audit_checklist_question_id');
    }
}
