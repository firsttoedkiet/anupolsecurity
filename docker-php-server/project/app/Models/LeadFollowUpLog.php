<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadFollowUpLog extends Model
{
    protected $table = 'lead_follow_up_logs';

    protected $fillable = [
        'parent_id',
        'website_quote_request_id',
        'contacted_by',
        'contacted_at',
        'channel',
        'outcome',
        'next_follow_up_date',
        'next_action',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'website_quote_request_id' => 'integer',
        'contacted_by' => 'integer',
        'contacted_at' => 'datetime',
        'next_follow_up_date' => 'date',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(WebsiteQuoteRequest::class, 'website_quote_request_id');
    }

    public function contactedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contacted_by');
    }
}
