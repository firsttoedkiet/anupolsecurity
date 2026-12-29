<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use HasFactory, AuditableChanges, RecordsApprovalDecisions, Voidable;

    private const RETURNED_STATUSES = ['mk_manager_rejected', 'executive_rejected', 'rejected', 'revision_requested'];

    protected $fillable = [
        'quotation_prefix_id',
        'client_id',
        'site_survey_info_id',
        'company_profile_version_id',
        'assigned_role_id',
        'quotation_date',
        'customer_name',
        'office_address',
        'work_location',
        'email',
        'tax_id',
        'contact_person',
        'location_type',
        'branch_detail',
        'notes',
        'footer_note_1',
        'footer_note_2',
        'footer_note_3',
        'footer_note_4',
        'vat_included',
        'approval_status',
        'mk_manager_note',
        'mk_manager_reviewed_by',
        'mk_manager_reviewed_at',
        'executive_note',
        'executive_reviewed_by',
        'executive_reviewed_at',
        'customer_status',
        'customer_rejection_reason',
        'needs_resurvey',
        'revision_no',
        'equipment_list',
        'images',
        'signed_document',
        'sign_proposer',
        'sign_managing_director',
        'signatory_signature',
        'parent_id',
    ];

    protected $casts = [
        'images' => 'array',
        'equipment_list' => 'array',
        'vat_included' => 'boolean',
        'needs_resurvey' => 'boolean',
        'mk_manager_reviewed_at' => 'datetime',
        'executive_reviewed_at' => 'datetime',
        'revision_no' => 'integer',
    ];

    /** ใบสำรวจที่ขอใหม่หลังลูกค้าไม่ยอมรับราคา และฝ่ายปฏิบัติการยังไม่ส่งผลกลับ */
    public function pendingResurvey(): ?SiteSurveyInfo
    {
        return SiteSurveyInfo::query()
            ->where('parent_id', $this->parent_id)
            ->where('quotation_id', $this->id)
            ->where('id', '!=', (int) $this->site_survey_info_id)
            ->where('status', '!=', SiteSurveyInfo::STATUS_RETURNED)
            ->latest('id')
            ->first();
    }

    public function siteSurvey()
    {
        return $this->belongsTo(SiteSurveyInfo::class, 'site_survey_info_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $quotation) {
            $quotation->created_by ??= auth()->id();
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * กลุ่มสถานะในหน้ารายการ แต่ละใบอยู่ได้กลุ่มเดียว
     */
    public function listStatusKey(): string
    {
        $approval = $this->approval_status ?: 'draft';

        return match (true) {
            $approval === 'approved' => match ($this->customer_status) {
                'accepted' => 'accepted',
                'rejected' => 'customer_rejected',
                default => 'awaiting_customer',
            },
            in_array($approval, ['pending_mk_manager', 'pending_executive'], true) => $approval,
            in_array($approval, self::RETURNED_STATUSES, true) => 'returned',
            default => 'draft',
        };
    }

    /** @return array{0: string, 1: string} ข้อความและสไตล์ของป้ายสถานะ */
    public function listStatus(): array
    {
        return self::listStatusLabels()[$this->listStatusKey()];
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function listStatusLabels(): array
    {
        return [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'mkt-pill-warning'],
            'returned' => [__('ส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'awaiting_customer' => [__('รอลูกค้าพิจารณา'), 'mkt-pill-primary'],
            'accepted' => [__('ลูกค้ายอมรับแล้ว'), 'mkt-pill-success'],
            'customer_rejected' => [__('ลูกค้าไม่ยอมรับ'), 'mkt-pill-danger'],
        ];
    }

    public function mkManagerReviewer()
    {
        return $this->belongsTo(User::class, 'mk_manager_reviewed_by');
    }

    public function executiveReviewer()
    {
        return $this->belongsTo(User::class, 'executive_reviewed_by');
    }

    public function client()
    {
        return $this->hasOne(User::class, 'id', 'client_id');
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function getTotalAmountAttribute()
    {
        return $this->items->sum('price_per_month');
    }

    /**
     * TOR SYS-05: ต้นทุนรวม/กำไร — null เมื่อไม่มีรายการไหนบันทึก cost_per_month เลย (ยังไม่กระทบเอกสารเดิม)
     */
    public function getTotalCostAttribute(): ?float
    {
        $hasCost = $this->items->contains(fn ($item) => $item->cost_per_month !== null);
        if (! $hasCost) {
            return null;
        }

        return (float) $this->items->sum('cost_per_month');
    }

    public function getProfitPercentAttribute(): ?float
    {
        $total = (float) $this->total_amount;
        $cost = $this->total_cost;
        if ($cost === null || $total <= 0) {
            return null;
        }

        return round((($total - $cost) / $total) * 100, 2);
    }

    public function getVatAmountAttribute()
    {
        if (!$this->vat_included) {
            return 0.0;
        }

        return $this->total_amount * (float) config('vat.rate', 0.07);
    }

    public function getGrandTotalAttribute()
    {
        return $this->total_amount + $this->vat_amount;
    }

    public function getTotalGuardsAttribute()
    {
        return $this->items->sum('total_count');
    }

    public function getTotalDayShiftAttribute()
    {
        return $this->items->sum('day_shift_count');
    }

    public function getTotalNightShiftAttribute()
    {
        return $this->items->sum('night_shift_count');
    }
}
