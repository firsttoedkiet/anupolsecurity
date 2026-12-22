<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentTemplate extends Model
{
    public const DOC_TYPE_QUOTATION = 'quotation';
    public const DOC_TYPE_CONTRACT = 'contract';
    public const DOC_TYPE_COMPANY_PROFILE = 'company_profile';

    public const DOC_TYPES = [
        self::DOC_TYPE_QUOTATION,
        self::DOC_TYPE_CONTRACT,
        self::DOC_TYPE_COMPANY_PROFILE,
    ];

    protected $table = 'document_templates';

    protected $fillable = [
        'parent_id',
        'doc_type',
        'name',
        'legacy_contract_setting_id',
        'current_version_id',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'legacy_contract_setting_id' => 'integer',
        'current_version_id' => 'integer',
        'is_active' => 'boolean',
        'created_by' => 'integer',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentTemplateVersion::class, 'document_template_id')->orderByDesc('version_no');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplateVersion::class, 'current_version_id');
    }

    public function legacyContractSetting(): BelongsTo
    {
        return $this->belongsTo(ContractSetting::class, 'legacy_contract_setting_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function docTypeLabels(): array
    {
        return [
            self::DOC_TYPE_QUOTATION => __('Quotation'),
            self::DOC_TYPE_CONTRACT => __('Contract'),
            self::DOC_TYPE_COMPANY_PROFILE => __('Company Profile'),
        ];
    }
}
