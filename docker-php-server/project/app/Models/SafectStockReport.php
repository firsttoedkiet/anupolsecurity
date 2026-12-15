<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SafectStockReport extends Model
{
    protected $fillable = [
        'parent_id',
        'client_id',
        'report_day',
        'month',
        'year_be',
        'period_month',
        'period_year_be',
    ];

    protected $casts = [
        'report_day' => 'integer',
        'month' => 'integer',
        'year_be' => 'integer',
        'period_month' => 'integer',
        'period_year_be' => 'integer',
    ];

    public function rows(): HasMany
    {
        return $this->hasMany(SafectStockReportRow::class)->orderBy('sort_order');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function clientDisplay(): string
    {
        $name = $this->client?->name;

        return $name !== null && $name !== '' ? (string) $name : '-';
    }

    /** แสดงหัวเอกสาร: วันที่ออกรายงาน */
    public function headerDateLine(): string
    {
        $day = max(1, min(31, (int) ($this->report_day ?? 1)));
        $monthName = \Carbon\Carbon::createFromDate(2000, max(1, min(12, (int) $this->month)), 1)
            ->locale(app()->getLocale())
            ->translatedFormat('F');

        return __('safect stock document date', [
            'day' => $day,
            'month' => $monthName,
            'year_be' => (int) $this->year_be,
        ]);
    }

    /** งวดตาราง (เดือน/ปี พ.ศ.) อ้างอิงปฏิทิน */
    public function periodLine(): string
    {
        $monthName = \Carbon\Carbon::createFromDate(2000, max(1, min(12, (int) $this->period_month)), 1)
            ->locale(app()->getLocale())
            ->translatedFormat('F');

        return __('safect stock period label', [
            'month' => $monthName,
            'year_be' => (int) $this->period_year_be,
        ]);
    }
}
