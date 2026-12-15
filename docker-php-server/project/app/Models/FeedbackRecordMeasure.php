<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackRecordMeasure extends Model
{
    protected $fillable = [
        'feedback_record_id',
        'sort_order',
        'measure_description',
        'responsible_person',
        'completion_date',
        'remarks',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'completion_date' => 'date',
    ];

    /** @return BelongsTo<FeedbackRecord, FeedbackRecordMeasure> */
    public function feedbackRecord(): BelongsTo
    {
        return $this->belongsTo(FeedbackRecord::class);
    }
}
