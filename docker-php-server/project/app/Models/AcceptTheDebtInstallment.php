<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcceptTheDebtInstallment extends Model
{
    protected $fillable = [
        'accept_the_debt_id',
        'sort_order',
        'installment_date',
        'amount',
    ];

    protected $casts = [
        'installment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function acceptTheDebt()
    {
        return $this->belongsTo(AcceptTheDebt::class);
    }
}
