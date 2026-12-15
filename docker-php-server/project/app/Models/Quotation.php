<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_prefix_id',
        'client_id',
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
    ];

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
