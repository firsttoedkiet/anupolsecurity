<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatrolOperationRecord extends Model
{
    protected $fillable = [
        'parent_id',
        'period_month',
        'period_year_be',
        'prepared_user_id',
        'prepared_by_name',
        'prepared_at',
        'prepared_signature',
        'approved_by_name',
        'approved_at',
        'approved_signature',
    ];

    protected $casts = [
        'period_month' => 'integer',
        'period_year_be' => 'integer',
        'prepared_user_id' => 'integer',
        'prepared_at' => 'date',
        'approved_at' => 'date',
    ];

    public function rows(): HasMany
    {
        return $this->hasMany(PatrolOperationRecordRow::class)->orderBy('sort_order');
    }

    public function periodLine(): string
    {
        $monthName = \Carbon\Carbon::createFromDate(2000, max(1, min(12, (int) $this->period_month)), 1)
            ->locale(app()->getLocale())
            ->translatedFormat('F');

        return __('patrol operation record period label', [
            'month' => $monthName,
            'year_be' => (int) $this->period_year_be,
        ]);
    }
}
