<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class SecurityEmploymentContract extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'parent_id',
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
        'subtotal_amount',
        'vat_rate',
        'vat_amount',
        'total_amount',
        'total_amount_thai',
        'liability_cap_amount',
        'status',
        'created_by',
        'updated_by',
        'invoice_new_id',
        'invoice_note',
        'employer_signature',
        'contractor_signature',
        'employer_witness_signature',
        'contractor_witness_signature',
        'signed_attachment',
    ];

    protected $casts = [
        'contract_date' => 'date',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'head_team_monthly_fee' => 'decimal:2',
        'guard_team_monthly_fee' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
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

    public function items()
    {
        return $this->hasMany(SecurityEmploymentContractItem::class, 'contract_id')->orderBy('sort_order');
    }

    public function invoiceNew()
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id');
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
        $this->subtotal_amount = round($sub, 2);
        $rate = (float) $this->vat_rate;
        $this->vat_amount = round($this->subtotal_amount * ($rate / 100), 2);
        $this->total_amount = round($this->subtotal_amount + $this->vat_amount, 2);
    }

    public static function generateContractNo(int $parentId): string
    {
        $beYear = (int) date('Y') + 543;
        $count = self::where('parent_id', $parentId)
            ->whereYear('created_at', (int) date('Y'))
            ->count();

        return sprintf('A.N.P. %d / %05d', $beYear, $count + 1);
    }
}
