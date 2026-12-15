<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalTrainingRequestParticipant extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'external_training_request_id',
        'line_no',
        'participant_name',
        'department',
        'cost_per_person',
        'remarks',
    ];

    protected $casts = [
        'cost_per_person' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<ExternalTrainingRequest, $this>
     */
    public function externalTrainingRequest(): BelongsTo
    {
        return $this->belongsTo(ExternalTrainingRequest::class, 'external_training_request_id');
    }
}
