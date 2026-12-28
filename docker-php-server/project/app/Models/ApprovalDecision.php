<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalDecision extends Model
{
    protected $fillable = [
        'parent_id',
        'module',
        'record_id',
        'action',
        'amount',
        'decided_by',
        'on_behalf_of',
        'reason',
        'source',
        'ip_address',
    ];

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
