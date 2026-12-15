<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorEvaluationRecordLine extends Model
{
    protected $fillable = [
        'vendor_evaluation_record_id',
        'line_no',
        'vendor_selection_id',
        'company_name',
        'products_services',
        'deliveries_count',
        'quality_pass_count',
        'quality_score',
        'delivery_ontime_count',
        'delivery_score',
        'price_stable_count',
        'price_score',
        'total_score',
        'remarks',
    ];

    protected $casts = [
        'quality_score' => 'float',
        'delivery_score' => 'float',
        'price_score' => 'float',
        'total_score' => 'float',
    ];

    public function record(): BelongsTo
    {
        return $this->belongsTo(VendorEvaluationRecord::class, 'vendor_evaluation_record_id');
    }

    public function vendorSelection(): BelongsTo
    {
        return $this->belongsTo(VendorSelection::class, 'vendor_selection_id');
    }
}
