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
        'operational_notes',
        'vat_included',
        'vat_rate',
        'billing_cycle',
        'billing_day',
        'billing_condition',
        'event_start_date',
        'event_end_date',
        'is_annual_event',
        'discount_type',
        'discount_value',
        'discount_amount',
        'discount_apply_mode',
        'discount_reason',
        'discount_applied_by',
        'discount_applied_at',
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
        'show_equipment_price_on_pdf',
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
        'show_equipment_price_on_pdf' => 'boolean',
        'billing_day' => 'integer',
        'event_start_date' => 'date',
        'event_end_date' => 'date',
        'is_annual_event' => 'boolean',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'discount_applied_at' => 'datetime',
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

    public function equipmentItems()
    {
        return $this->hasMany(QuotationEquipmentItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** ราคาขายอุปกรณ์รวม แสดงแยกตาราง ไม่บวกเข้า grand_total ของค่าบริการรายเดือน */
    public function getEquipmentTotalSellingAttribute(): float
    {
        return round((float) $this->equipmentItems->sum('total_price'), 2);
    }

    /** ต้นทุนอุปกรณ์ภายใน ห้ามแสดงบนเอกสารลูกค้า */
    public function getEquipmentTotalCostAttribute(): float
    {
        return round((float) $this->equipmentItems->sum('cost_total_price'), 2);
    }

    /**
     * รายการอุปกรณ์สำหรับแสดงผล ใบเก่าอ่านจาก equipment_list
     *
     * @return \Illuminate\Support\Collection<int, QuotationEquipmentItem>
     */
    public function getResolvedEquipmentItemsAttribute(): \Illuminate\Support\Collection
    {
        if ($this->equipmentItems->isNotEmpty()) {
            return collect($this->equipmentItems->all());
        }

        return collect($this->equipment_list ?? [])
            ->filter(fn ($row) => is_array($row) && trim((string) ($row['item'] ?? '')) !== '')
            ->values()
            ->map(function (array $row) {
                [$quantity, $unit] = QuotationEquipmentItem::parseQuantityText((string) ($row['qty'] ?? ''));

                return new QuotationEquipmentItem([
                    'item_name' => $row['item'],
                    'equipment_type' => QuotationEquipmentItem::TYPE_SITE,
                    'quantity' => $quantity,
                    'unit' => $unit,
                    'remarks' => $row['remarks'] ?? null,
                ]);
            });
    }

    public function discountApprover()
    {
        return $this->belongsTo(User::class, 'discount_applied_by');
    }

    /** วงเงินที่หัวหน้าฝ่ายการตลาดอนุมัติจบได้ 0 = ต้องผ่านผู้บริหารทุกใบ */
    public function approvalThresholdAmount(): float
    {
        return marketingQuotationExecutiveThreshold((int) $this->parent_id);
    }

    public function requiresExecutiveApproval(): bool
    {
        $threshold = $this->approvalThresholdAmount();

        return $threshold <= 0 || (float) $this->grand_total > $threshold;
    }

    /** อนุมัติจบที่หัวหน้าฝ่ายการตลาดเพราะยอดไม่เกินวงเงิน */
    public function approvedWithinThreshold(): bool
    {
        return $this->approval_status === 'approved' && !$this->executive_reviewed_by && $this->mk_manager_reviewed_by;
    }

    /** วันที่เอกสารอนุมัติครบ ใช้บนตราประทับฉบับสมบูรณ์ */
    public function finalApprovedAt(): ?\Carbon\CarbonInterface
    {
        return $this->approval_status === 'approved'
            ? ($this->executive_reviewed_at ?? $this->mk_manager_reviewed_at)
            : null;
    }

    /** สัญญาล่าสุดที่ยังไม่ถูกยกเลิก */
    public function latestContract()
    {
        return $this->hasOne(SecurityEmploymentContract::class, 'quotation_id')->latestOfMany();
    }

    public function sourceLead()
    {
        return $this->hasOne(WebsiteQuoteRequest::class, 'converted_quotation_id')->latestOfMany();
    }

    /** @return array<string, string> */
    public static function outcomeLabels(): array
    {
        return [
            'won' => __('ทำสัญญาสำเร็จ'),
            'lost' => __('ไม่สำเร็จ'),
            'in_progress' => __('อยู่ระหว่างดำเนินการ'),
        ];
    }

    /** ผลการขายของใบนี้ ใช้ทั้งรายงานประจำปีและการเตือนก่อนช่วงจัดงาน */
    public function outcome(): string
    {
        if ($this->latestContract?->customer_sign_status === 'signed' || $this->customer_status === 'accepted') {
            return 'won';
        }

        return $this->customer_status === 'rejected' || $this->sourceLead?->status === WebsiteQuoteRequest::STATUS_LOST
            ? 'lost'
            : 'in_progress';
    }

    /** วันครบรอบช่วงจัดงานครั้งถัดไปนับจากวันที่ให้มา งานวันที่ 29 ก.พ. ใช้ 28 ก.พ. ในปีปกติ */
    public function nextEventAnniversary(\Carbon\CarbonInterface $from): ?\Carbon\CarbonImmutable
    {
        if (!$this->event_start_date) {
            return null;
        }

        $event = $this->event_start_date->toImmutable()->startOfDay();
        $years = max(1, $from->year - $event->year);
        $next = $event->addYearsNoOverflow($years);

        return $next->lt($from->copy()->startOfDay()) ? $event->addYearsNoOverflow($years + 1) : $next;
    }

    public function eventPeriodText(): string
    {
        if (!$this->event_start_date) {
            return '';
        }

        return btDate($this->event_start_date, 'd/m/Y')
            . ($this->event_end_date && !$this->event_end_date->isSameDay($this->event_start_date) ? ' – ' . btDate($this->event_end_date, 'd/m/Y') : '');
    }

    /** ยอดเดิมก่อนส่วนลดและก่อนภาษี */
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
        $total = (float) $this->net_subtotal;
        $cost = $this->total_cost;
        if ($cost === null || $total <= 0) {
            return null;
        }

        return round((($total - $cost) / $total) * 100, 2);
    }

    /** ส่วนลดเป็นบาท คำนวณจากยอดรายการปัจจุบันเสมอ */
    public function getResolvedDiscountAmountAttribute(): float
    {
        return self::calculateDiscount((float) $this->total_amount, (string) $this->discount_type, (float) $this->discount_value);
    }

    public static function calculateDiscount(float $base, string $type, float $value): float
    {
        return match ($type) {
            'percent' => round($base * (min(100.0, max(0.0, $value)) / 100), 2),
            'fixed' => round(min($base, max(0.0, $value)), 2),
            default => 0.0,
        };
    }

    public function getNetSubtotalAttribute(): float
    {
        return max(0.0, round((float) $this->total_amount - $this->resolved_discount_amount, 2));
    }

    /** อัตราภาษีที่ใช้กับใบนี้ ใบที่ให้ส่วนลดแล้วล็อกอัตรา ณ วันที่คำนวณไว้ */
    public function getEffectiveVatRateAttribute(): float
    {
        return (float) ($this->vat_rate ?? config('vat.rate', 0.07));
    }

    public function getVatPercentLabelAttribute(): string
    {
        return rtrim(rtrim(number_format($this->effective_vat_rate * 100, 2), '0'), '.') . '%';
    }

    /** หักส่วนลดก่อนคำนวณภาษี ตามประมวลรัษฎากร มาตรา 79 */
    public function getVatAmountAttribute(): float
    {
        if (!$this->vat_included) {
            return 0.0;
        }

        return round($this->net_subtotal * $this->effective_vat_rate, 2);
    }

    public function getGrandTotalAttribute(): float
    {
        return round($this->net_subtotal + $this->vat_amount, 2);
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
