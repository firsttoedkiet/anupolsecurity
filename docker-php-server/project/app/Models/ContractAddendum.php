<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class ContractAddendum extends Model
{
    use AuditableChanges, Voidable;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_APPLIED_TO_BILLING = 'applied_to_billing';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_VOID = 'void';

    protected $table = 'contract_addendums';

    protected $fillable = [
        'parent_id',
        'security_employment_contract_id',
        'addendum_no',
        'effective_date',
        'headcount_delta',
        'old_headcount',
        'new_headcount',
        'monthly_rate_delta',
        'new_monthly_total',
        'reason',
        'status',
        'invoice_new_id',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'headcount_delta' => 'integer',
        'old_headcount' => 'integer',
        'new_headcount' => 'integer',
        'monthly_rate_delta' => 'decimal:2',
        'new_monthly_total' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function contract()
    {
        return $this->belongsTo(SecurityEmploymentContract::class, 'security_employment_contract_id');
    }

    public function invoiceNew()
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isAppliedToBilling(): bool
    {
        return $this->status === self::STATUS_APPLIED_TO_BILLING;
    }
}
