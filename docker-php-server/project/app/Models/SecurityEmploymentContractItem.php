<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityEmploymentContractItem extends Model
{
    protected $fillable = [
        'contract_id',
        'working_hours',
        'position',
        'day_shift_count',
        'night_shift_count',
        'total_count',
        'price_per_person',
        'price_per_month',
        'sort_order',
    ];

    protected $casts = [
        'price_per_person' => 'decimal:2',
        'price_per_month' => 'decimal:2',
    ];

    public function contract()
    {
        return $this->belongsTo(SecurityEmploymentContract::class, 'contract_id');
    }
}
