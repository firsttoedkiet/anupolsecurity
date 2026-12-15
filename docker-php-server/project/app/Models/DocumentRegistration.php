<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentRegistration extends Model
{
    public const TYPE_MANUAL = 'manual';

    public const TYPE_REGULATION = 'regulation';

    public const TYPE_WORK_INSTRUCTION = 'work_instruction';

    public const TYPE_FORM = 'form';

    public const TYPE_OTHER = 'other';

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_MANUAL => __('document registration type manual'),
            self::TYPE_REGULATION => __('document registration type regulation'),
            self::TYPE_WORK_INSTRUCTION => __('document registration type work instruction'),
            self::TYPE_FORM => __('document registration type form'),
            self::TYPE_OTHER => __('document registration type other'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function allowedTypes(): array
    {
        return [
            self::TYPE_MANUAL,
            self::TYPE_REGULATION,
            self::TYPE_WORK_INSTRUCTION,
            self::TYPE_FORM,
            self::TYPE_OTHER,
        ];
    }

    public function displayTypeLabel(): string
    {
        $labels = self::typeLabels();
        if ($this->document_type === self::TYPE_OTHER && $this->other_type_label !== null && trim($this->other_type_label) !== '') {
            return $labels[self::TYPE_OTHER] . ' (' . $this->other_type_label . ')';
        }

        return $labels[$this->document_type] ?? $this->document_type;
    }

    protected $fillable = [
        'parent_id',
        'document_type',
        'other_type_label',
        'document_code',
        'title',
        'revision_no',
        'revision_date',
        'effective_date',
    ];

    protected $casts = [
        'revision_date' => 'date',
        'effective_date' => 'date',
    ];
}
