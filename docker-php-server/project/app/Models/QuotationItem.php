<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuotationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_id',
        'working_day',
        'working_hours',
        'position',
        'day_shift_count',
        'night_shift_count',
        'total_count',
        'price_per_person',
        'price_per_month',
        'cost_per_month',
    ];

    protected $casts = [
        'price_per_person' => 'decimal:2',
        'price_per_month' => 'decimal:2',
        'cost_per_month' => 'decimal:2',
    ];

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }
}
