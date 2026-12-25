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
     * TOR SYS-17: delegate ไป DocumentTypeCatalog — tenant ตั้งค่าเองได้ผ่าน General Settings
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return \App\Support\DocumentTypeCatalog::options();
    }

    /**
     * @return list<string>
     */
    public static function allowedTypes(): array
    {
        return \App\Support\DocumentTypeCatalog::values();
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
