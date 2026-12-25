<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use HasFactory, AuditableChanges, Voidable;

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

    public function siteSurvey()
    {
        return $this->belongsTo(SiteSurveyInfo::class, 'site_survey_info_id');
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
