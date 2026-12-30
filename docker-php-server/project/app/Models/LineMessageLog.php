<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineMessageLog extends Model
{
    public const CHANNEL_GUARD_BOT = 'guard_bot';
    public const CHANNEL_MAIN_OA = 'main_oa';

    public const STATUS_SENT = 'sent';
    public const STATUS_BLOCKED_BUDGET = 'blocked_budget';
    public const STATUS_BLOCKED_LEVEL = 'blocked_level';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'parent_id',
        'channel',
        'source',
        'category',
        'related_type',
        'related_id',
        'dedupe_key',
        'recipients',
        'blocked',
        'status',
        'error_message',
    ];

    protected $casts = [
        'recipients' => 'integer',
        'blocked' => 'boolean',
    ];
}
