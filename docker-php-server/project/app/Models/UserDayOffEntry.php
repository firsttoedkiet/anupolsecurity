<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $off_date
 * @property Carbon|null $range_start
 * @property Carbon|null $range_end
 */
class UserDayOffEntry extends Model
{
    public const ENTRY_SINGLE = 'single';

    public const ENTRY_RANGE = 'range';

    protected $fillable = [
        'parent_id',
        'user_id',
        'entry_type',
        'off_date',
        'range_start',
        'range_end',
        'note',
    ];

    protected $casts = [
        'off_date' => 'date',
        'range_start' => 'date',
        'range_end' => 'date',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
