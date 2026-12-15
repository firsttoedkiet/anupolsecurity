<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditChecklist extends Model
{
    public const RESULT_NC = 'nc';

    public const RESULT_OB = 'ob';

    public const RESULT_C = 'c';

    /**
     * @return list<string>
     */
    public static function allowedResults(): array
    {
        return [self::RESULT_NC, self::RESULT_OB, self::RESULT_C];
    }

    protected $fillable = [
        'parent_id',
        'question_unit_scope',
        'audited_unit',
        'audit_topics',
        'page_no',
        'audit_date',
    ];

    protected $casts = [
        'audit_date' => 'date',
    ];

    public function responses(): HasMany
    {
        return $this->hasMany(AuditChecklistResponse::class)->orderBy('snapshot_sort_order')->orderBy('id');
    }
}
