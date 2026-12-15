<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * @property numeric-string|null $late_fine
 * @property numeric-string|null $early_checkout_fine
 */
class Attendance extends Model
{
    use HasFactory;
    protected $fillable = [
        'guard_id',
        'client',
        'location',
        'date',
        'start_time',
        'end_time',
        'check_in_photo',
        'check_out_photo',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'notes',
        'late_fine',
        'early_checkout_fine',
        'parent_id',
    ];

    protected $casts = [
        'late_fine' => 'decimal:2',
        'early_checkout_fine' => 'decimal:2',
    ];

    public static function hasEarlyCheckoutFineColumn(): bool
    {
        static $cached = null;
        if ($cached === null) {
            $cached = Schema::hasColumn('attendances', 'early_checkout_fine');
        }

        return $cached;
    }

    public function clients()
    {
        return $this->hasOne('App\Models\User', 'id', 'client');
    }
    public function guards()
    {
        return $this->hasOne('App\Models\User', 'id', 'guard_id');
    }
    public function locationes()
    {
        return $this->hasOne('App\Models\ClientLocation', 'id', 'location');
    }
}
