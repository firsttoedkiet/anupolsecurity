<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRequestDistributionRow extends Model
{
    protected $fillable = [
        'document_request_id',
        'sort_order',
        'recipient_name',
        'department',
        'receive_date',
        'return_date',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'receive_date' => 'date',
        'return_date' => 'date',
    ];

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class);
    }
}
