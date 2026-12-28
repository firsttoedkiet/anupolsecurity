<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineMessageLog extends Model
{
    public const CHANNEL_GUARD_BOT = 'guard_bot';
    public const CHANNEL_MAIN_OA = 'main_oa';

    protected $fillable = [
        'parent_id',
        'channel',
        'source',
        'recipients',
        'blocked',
    ];

    protected $casts = [
        'recipients' => 'integer',
        'blocked' => 'boolean',
    ];
}
