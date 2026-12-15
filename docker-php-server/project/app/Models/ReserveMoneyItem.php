<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReserveMoneyItem extends Model
{
    protected $table = 'reserve_money_items';

    protected $fillable = [
        'reserve_money_id',
        'sort_order',
        'item_date',
        'item_name',
        'amount',
        'notes',
        'work_task',
        'origin_district',
        'destination_district',
        'distance_km',
        'odometer_photo',
    ];

    protected $casts = [
        'item_date' => 'date',
        'amount' => 'decimal:2',
        'distance_km' => 'decimal:2',
    ];

    public function reserveMoney()
    {
        return $this->belongsTo(ReserveMoney::class);
    }
}
