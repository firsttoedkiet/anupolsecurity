<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerSatisfactionForm extends Model
{
    public const CRITERIA_COUNT = 7;

    public const MAX_TOTAL_SCORE = 28;

    /** @return array<int, string> Translation keys csf_item_1 … csf_item_7 */
    public static function itemTranslationKeys(): array
    {
        $keys = [];
        for ($i = 1; $i <= self::CRITERIA_COUNT; $i++) {
            $keys[] = 'csf_item_' . $i;
        }

        return $keys;
    }

    protected $fillable = [
        'parent_id',
        'customer_name',
        'assessment_date',
        'items',
        'total_score',
        'satisfaction_rate',
        'grade',
        'suggestions',
        'improvement_details',
        'customer_signature_name',
        'staff_signature_name',
        'customer_signature_image',
        'staff_signature_image',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'assessment_date' => 'date',
        'items' => 'array',
        'satisfaction_rate' => 'decimal:2',
    ];
}
