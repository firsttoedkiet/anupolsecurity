<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckInLocationLineupPhoto extends Model
{
    protected $fillable = [
        'parent_id',
        'check_in_location_id',
        'check_in_date',
        'uploaded_by_user_id',
        'photo_path',
    ];

    protected $casts = [
        'check_in_date' => 'date',
    ];

    public function checkInLocation(): BelongsTo
    {
        return $this->belongsTo(CheckInLocation::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
