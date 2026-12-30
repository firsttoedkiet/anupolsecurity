<?php

namespace App\Models;

use Carbon\Carbon;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class SecurityEmploymentContract extends Model
{
    use AuditableChanges, RecordsApprovalDecisions, Voidable;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'parent_id',
        'client_id',
        'quotation_id',
        'template_version_id',
        'parent_contract_id',
        'contract_no',
        'contract_date',
        'contractor_company_name',
        'contractor_address',
        'contractor_rep_name',
        'contractor_rep_title',
        'employer_company_name',
        'employer_address',
        'employer_client_location_id',
        'employer_rep_name',
        'employer_rep_title',
        'employer_witness_name',
        'contractor_witness_name',
        'site_location_detail',
        'contract_start_date',
        'contract_end_date',
        'renewal_period_months',
        'head_count',
        'head_team_monthly_fee',
        'guard_count',
        'guard_team_monthly_fee',
        'subtotal_before_discount',
        'discount_type',
        'discount_value',
        'discount_amount',
        'discount_reason',
        'subtotal_amount',
        'vat_rate',
        'vat_amount',
        'total_amount',
        'total_amount_thai',
        'liability_cap_amount',
        'status',
        'executive_approval_status',
        'mk_manager_note',
        'mk_manager_reviewed_by',
        'mk_manager_reviewed_at',
        'executive_note',
        'executive_reviewed_by',
        'executive_reviewed_at',
        'customer_sign_status',
        'customer_revision_note',
        'revision_no',
        'created_by',
        'updated_by',
        'invoice_new_id',
        'invoice_note',
        'billing_cycle',
        'billing_day',
        'billing_condition',
        'operational_notes',
        'event_start_date',
        'event_end_date',
        'employer_signature',
        'contractor_signature',
        'employer_witness_signature',
        'contractor_witness_signature',
        'signed_attachment',
        'client_draft_pdf_path',
        'postal_tracking_no',
        'postal_carrier',
        'sent_date',
        'signed_received_date',
        'is_master_copy',
    ];

    protected $casts = [
        'contract_date' => 'date',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'sent_date' => 'date',
        'signed_received_date' => 'date',
        'mk_manager_reviewed_at' => 'datetime',
        'executive_reviewed_at' => 'datetime',
        'revision_no' => 'integer',
        'is_master_copy' => 'boolean',
        'head_team_monthly_fee' => 'decimal:2',
        'guard_team_monthly_fee' => 'decimal:2',
        'subtotal_before_discount' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'billing_day' => 'integer',
        'event_start_date' => 'date',
        'event_end_date' => 'date',
        'vat_rate' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'liability_cap_amount' => 'decimal:2',
    ];

    public static function thaiDate(?Carbon $date): string
    {
        if (!$date) {
            return '';
        }
        $months = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];
        $d = $date->copy();
        $be = (int) $d->format('Y') + 543;

        return $d->day . ' เดือน ' . ($months[(int) $d->format('n')] ?? '') . ' พ.ศ. ' . $be;
    }

    public function mkManagerReviewer()
    {
        return $this->belongsTo(User::class, 'mk_manager_reviewed_by');
    }

    public function executiveReviewer()
    {
        return $this->belongsTo(User::class, 'executive_reviewed_by');
    }

    /** มีไฟล์สัญญาที่คนอัปโหลดเอง (ไม่ใช่ PDF ที่ระบบสร้าง) */
    public function hasUploadedSignedFile(): bool
    {
        return $this->signed_attachment
            && !str_starts_with(basename($this->signed_attachment), 'auto-sec-')
            && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->signed_attachment);
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function parentContract()
    {
        return $this->belongsTo(self::class, 'parent_contract_id');
    }

    public function renewals()
    {
        return $this->hasMany(self::class, 'parent_contract_id');
    }

    public function addendums()
    {
        return $this->hasMany(ContractAddendum::class, 'security_employment_contract_id')->orderByDesc('id');
    }

    public function items()
    {
        return $this->hasMany(SecurityEmploymentContractItem::class, 'contract_id')->orderBy('sort_order');
    }

    /** อุปกรณ์ตามสัญญา ทั้งของหน่วยงานและของติดตัว รปภ. */
    public function equipmentItems()
    {
        return $this->hasMany(ContractEquipmentItem::class)->orderBy('id');
    }

    public function siteEquipmentItems()
    {
        return $this->equipmentItems()->where('equipment_scope', 'site');
    }

    public function personalEquipmentItems()
    {
        return $this->equipmentItems()->where('equipment_scope', 'personal');
    }

    public function invoiceNew()
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id');
    }

    /**
     * จำนวนคนตามสัญญา (รวมทุกตำแหน่ง) — ยึดรายการตำแหน่งในสัญญาก่อน แล้วจึงใช้ head_count + guard_count
     * ไม่ใช่ตัวเลขเดียวกับ guard_headcount ในใบสำรวจ ซึ่งเป็นจำนวนที่สายตรวจแนะนำก่อนเสนอราคา
     */
    public function contractedHeadcount(): int
    {
        $fromItems = (int) $this->items->sum(fn ($item) => self::itemHeadcount($item));

        return $fromItems > 0 ? $fromItems : (int) $this->head_count + (int) $this->guard_count;
    }

    /**
     * สรุปจำนวนคนแยกตำแหน่ง เช่น "security guard 4, security chief 2"
     */
    public function headcountBreakdown(): string
    {
        return $this->items
            ->filter(fn ($item) => self::itemHeadcount($item) > 0)
            ->map(fn ($item) => trim((string) ($item->position ?: __('พนักงานรักษาความปลอดภัย'))) . ' ' . self::itemHeadcount($item))
            ->implode(', ');
    }

    public function isPendingApproval(): bool
    {
        return in_array($this->executive_approval_status, ['pending_mk_manager', 'pending_executive'], true);
    }

    /**
     * สัญญาที่เผยแพร่ไว้แล้วคงสถานะเดิมได้ ส่วนฉบับร่างต้องอนุมัติและลงนามครบก่อน
     */
    public function canBePublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED || $this->canOpenSite();
    }

    public function canOpenSite(): bool
    {
        return $this->executive_approval_status === 'approved' && $this->customer_sign_status === 'signed';
    }

    /**
     * ผู้บริหารอนุมัติแล้ว: ห้ามแก้เนื้อหาสัญญา ถ้าลูกค้าขอแก้ คำสั่งลูกค้าขอแก้ไขจะพาสัญญากลับเป็นร่างก่อน
     */
    public function isApprovalLocked(): bool
    {
        return $this->executive_approval_status === 'approved';
    }

    /**
     * วงเงินรับผิดข้อ 3.7 สำหรับพิมพ์ในสัญญา ไม่ได้ระบุไว้ใช้ 50,000 บาทตามแบบสัญญามาตรฐาน
     */
    public function liabilityCapText(): string
    {
        $amount = (float) $this->liability_cap_amount > 0 ? (float) $this->liability_cap_amount : 50000.0;
        $hasSatang = fmod(round($amount * 100), 100) > 0;

        return ($hasSatang ? number_format($amount, 2) : number_format($amount) . '.-')
            . ' บาท (' . bahtText($amount, true) . ')';
    }

    /**
     * จำนวนคนที่ต้องจัดหาเข้าหน่วยงาน: ตามสัญญา และใช้ใบสำรวจเฉพาะเมื่อสัญญาไม่มีตัวเลข
     */
    public function requiredHeadcount(?SiteSurveyInfo $survey): int
    {
        return $this->contractedHeadcount() ?: (int) ($survey?->guard_headcount ?? 0);
    }

    /**
     * กะที่สอดคล้องกับ requiredHeadcount(): ใช้ข้อความจากใบสำรวจเมื่อจำนวนตรงกัน ไม่ตรงให้สรุปจากสัญญา
     */
    public function requiredShiftInfo(?SiteSurveyInfo $survey): ?string
    {
        $day = (int) $this->items->sum('day_shift_count');
        $night = (int) $this->items->sum('night_shift_count');
        $matchesSurvey = $survey?->shift_info
            && (int) $survey->guard_headcount === $this->requiredHeadcount($survey);

        if ($matchesSurvey || $day + $night === 0) {
            return $survey?->shift_info;
        }

        return "กลางวัน {$day} นาย / กลางคืน {$night} นาย";
    }

    private static function itemHeadcount($item): int
    {
        $total = (int) ($item->total_count ?? 0);

        return $total > 0 ? $total : (int) ($item->day_shift_count ?? 0) + (int) ($item->night_shift_count ?? 0);
    }

    /**
     * ใบวางบิลล่าสุดของสัญญานี้ (รองรับสัญญาเดิมที่ผูกผ่าน invoice_new_id)
     */
    public function latestInvoice(): ?InvoiceNew
    {
        return InvoiceNew::query()
            ->where('parent_id', $this->parent_id)
            ->where('security_employment_contract_id', $this->id)
            ->orderByDesc('id')
            ->first() ?? $this->invoiceNew;
    }

    public function employerClientLocation()
    {
        return $this->belongsTo(ClientLocation::class, 'employer_client_location_id');
    }

    public function getEmployerSiteLabelAttribute(): string
    {
        if (!$this->employer_client_location_id) {
            return '';
        }
        $loc = $this->relationLoaded('employerClientLocation')
            ? $this->employerClientLocation
            : ClientLocation::find($this->employer_client_location_id);
        if (!$loc) {
            return '';
        }

        return trim((string) $loc->site_name);
    }

    /**
     * ชื่อบริษัทผู้ว่าจ้าง + ชื่อไซต์หลัก (สำหรับข้อความในเอกสารสัญญา)
     */
    public function getEmployerNameWithSiteAttribute(): string
    {
        $name = trim((string) ($this->employer_company_name ?? ''));
        $site = trim((string) $this->employer_site_label);
        if ($site === '') {
            return $name;
        }

        return $name.' — '.$site;
    }

    public function recalculateAmounts(): void
    {
        $sub = $this->items->sum(fn ($i) => (float) $i->price_per_month);
        if ($sub == 0) {
            $sub = (float) $this->head_team_monthly_fee + (float) $this->guard_team_monthly_fee;
        }
        // ส่วนลดจากผู้บริหารต้องอยู่ต่อเมื่อแก้รายการในร่างสัญญา
        $this->discount_amount = Quotation::calculateDiscount(round($sub, 2), (string) $this->discount_type, (float) $this->discount_value);
        $this->subtotal_before_discount = (float) $this->discount_amount > 0 ? round($sub, 2) : null;
        $this->subtotal_amount = round($sub - (float) $this->discount_amount, 2);
        $rate = (float) $this->vat_rate;
        $this->vat_amount = round($this->subtotal_amount * ($rate / 100), 2);
        $this->total_amount = round($this->subtotal_amount + $this->vat_amount, 2);
    }

    /** คัดลอกราคาและส่วนลดจากใบเสนอราคา ใช้ตอนสร้างสัญญาและตอนผู้บริหารแก้ส่วนลดขณะสัญญายังเป็นร่าง */
    public function applyQuotationPricing(Quotation $quotation): void
    {
        $discount = $quotation->resolved_discount_amount;
        $this->subtotal_before_discount = $discount > 0 ? round((float) $quotation->total_amount, 2) : null;
        $this->discount_type = $discount > 0 ? $quotation->discount_type : 'none';
        $this->discount_value = $discount > 0 ? $quotation->discount_value : 0;
        $this->discount_amount = $discount;
        $this->discount_reason = $discount > 0 ? $quotation->discount_reason : null;
        $this->subtotal_amount = $quotation->net_subtotal;
        $this->vat_rate = $quotation->vat_included ? round($quotation->effective_vat_rate * 100, 2) : 0;
        $this->vat_amount = $quotation->vat_amount;
        $this->total_amount = $quotation->grand_total;
        $this->total_amount_thai = bahtText($quotation->grand_total, true);
    }

    /** รอบวางบิลที่ใช้จริง: ตามสัญญาก่อน ถ้าสัญญาไม่ได้ระบุใช้ของลูกค้า */
    public function billingTerms(): array
    {
        $own = $this->billing_cycle || $this->billing_day || $this->billing_condition;
        $source = $own ? $this : $this->client;

        return [
            'cycle' => $source?->billing_cycle,
            'day' => $source?->billing_day,
            'condition' => $source?->billing_condition,
        ];
    }

    public function billingTermsText(): string
    {
        return \App\Support\BillingCycleCatalog::summary(...array_values($this->billingTerms()));
    }

    public static function generateContractNo(int $parentId): string
    {
        $beYear = (int) date('Y') + 543;
        $prefixPattern = sprintf('A.N.P. %d / ', $beYear);

        // หาเลขลำดับสูงสุดที่มีอยู่จริงในปี พ.ศ. นี้ เพื่อกันตัวนับ document_sequences ล้าหลังแล้วชนเลขเดิม
        $maxExisting = 0;
        $existingNos = self::where('parent_id', $parentId)
            ->where('contract_no', 'like', $prefixPattern . '%')
            ->pluck('contract_no');
        foreach ($existingNos as $no) {
            if (preg_match('/\/\s*(\d+)$/', trim((string) $no), $m)) {
                $num = (int) $m[1];
                if ($num > $maxExisting) {
                    $maxExisting = $num;
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('document_sequences')) {
            if ($maxExisting > 0) {
                $existingSeq = \Illuminate\Support\Facades\DB::table('document_sequences')
                    ->where('parent_id', $parentId)
                    ->where('doc_type', 'security_employment_contract')
                    ->where('period_key', (string) $beYear)
                    ->first();

                if ($existingSeq && (int) $existingSeq->last_number < $maxExisting) {
                    \Illuminate\Support\Facades\DB::table('document_sequences')
                        ->where('id', $existingSeq->id)
                        ->update([
                            'last_number' => $maxExisting,
                            'updated_at' => now(),
                        ]);
                } elseif (!$existingSeq) {
                    \Illuminate\Support\Facades\DB::table('document_sequences')->insert([
                        'parent_id' => $parentId,
                        'doc_type' => 'security_employment_contract',
                        'prefix' => 'ANP',
                        'period_key' => (string) $beYear,
                        'last_number' => $maxExisting,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $seq = app(\App\Services\Marketing\DocumentSequenceService::class)
                ->nextNumber($parentId, 'security_employment_contract', 'ANP', (string) $beYear, 5);
            if (preg_match('/-(\d+)$/', $seq, $m)) {
                return sprintf('A.N.P. %d / %05d', $beYear, (int) $m[1]);
            }
        }

        $count = self::where('parent_id', $parentId)
            ->whereYear('created_at', (int) date('Y'))
            ->count();

        return sprintf('A.N.P. %d / %05d', $beYear, max($maxExisting, $count) + 1);
    }
}
