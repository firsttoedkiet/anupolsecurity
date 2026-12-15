<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedbackRecord extends Model
{
    protected $fillable = [
        'parent_id',
        'received_date',
        'received_time',
        'reporter_name',
        'intake_receiver_name',
        'detail_text',
        'consideration_suggestion',
        'consideration_complaint',
        'reference_car_no',
        'reviewer_name',
        'followup_effective',
        'followup_pending',
        'followup_pending_date',
        'implementation_evidence',
        'follower_name',
        'follower_date',
        'approver_name',
        'approver_date',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'received_date' => 'date',
        'consideration_suggestion' => 'boolean',
        'consideration_complaint' => 'boolean',
        'followup_effective' => 'boolean',
        'followup_pending' => 'boolean',
        'followup_pending_date' => 'date',
        'follower_date' => 'date',
        'approver_date' => 'date',
    ];

    /** @return HasMany<FeedbackRecordMeasure, FeedbackRecord> */
    public function measures(): HasMany
    {
        return $this->hasMany(FeedbackRecordMeasure::class)->orderBy('sort_order')->orderBy('id');
    }
}
