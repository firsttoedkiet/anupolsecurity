<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class WageRateAgreement extends Model
{
    use AuditableChanges, Voidable;

    public const STATUS_PRE_CONTRACT_DRAFT = 'pre_contract_draft';
    public const STATUS_DRAFT = 'draft';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_VOID = 'void';

    protected $table = 'wage_rate_agreements';

    protected $fillable = [
        'parent_id',
        'agreement_no',
        'client_id',
        'client_location_id',
        'quotation_id',
        'site_survey_info_id',
        'security_employment_contract_id',
        'headcount',
        'shift_info',
        'monthly_rate_per_guard',
        'total_monthly_amount',
        'effective_date',
        'notes',
        'status',
        'assigned_role_id',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'headcount' => 'integer',
        'monthly_rate_per_guard' => 'decimal:2',
        'total_monthly_amount' => 'decimal:2',
        'effective_date' => 'date',
        'approved_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function clientLocation()
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function siteSurveyInfo()
    {
        return $this->belongsTo(SiteSurveyInfo::class, 'site_survey_info_id');
    }

    public function contract()
    {
        return $this->belongsTo(SecurityEmploymentContract::class, 'security_employment_contract_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return in_array($this->status, [self::STATUS_PRE_CONTRACT_DRAFT, self::STATUS_DRAFT], true);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
