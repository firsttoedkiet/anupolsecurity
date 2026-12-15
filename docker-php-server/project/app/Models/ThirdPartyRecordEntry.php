<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdPartyRecordEntry extends Model
{
    protected $fillable = [
        'third_party_record_id',
        'sort_order',
        'entry_date',
        'full_name',
        'id_card',
        'vehicle_type',
        'vehicle_brand',
        'vehicle_plate',
        'vehicle_color',
        'time_in',
        'time_out',
        'purpose',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];

    public function thirdPartyRecord()
    {
        return $this->belongsTo(ThirdPartyRecord::class);
    }
}
