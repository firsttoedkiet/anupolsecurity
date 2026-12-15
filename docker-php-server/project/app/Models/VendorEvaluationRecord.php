<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorEvaluationRecord extends Model
{
    protected $fillable = [
        'document_no',
        'period_from',
        'period_to',
        'report_year_label',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'period_from' => 'date',
        'period_to' => 'date',
    ];

    /**
     * @return HasMany<VendorEvaluationRecordLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(VendorEvaluationRecordLine::class, 'vendor_evaluation_record_id')
            ->orderBy('line_no');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        $year = (int) date('Y') + 543;

        return 'VER-' . $year . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
