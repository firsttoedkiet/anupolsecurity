<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class EmployeeWorkingSummary extends Model
{
    public const PERIOD_FIRST = 'first';

    public const PERIOD_SECOND = 'second';

    public const PERIOD_SCOPE_HALF = 'half';

    public const PERIOD_SCOPE_MONTH = 'month';

    public const PERIOD_SCOPE_YEAR = 'year';

    public const PERIOD_SCOPE_RANGE = 'range';

    public const REPORT_VIEW_EMPLOYEE = 'employee';

    public const REPORT_VIEW_DAY = 'day';

    public const REPORT_VIEW_MONTH = 'month';

    public const REPORT_VIEW_YEAR = 'year';

    public const REPORT_VIEW_UNIT = 'unit';

    protected $fillable = [
        'parent_id',
        'title',
        'period_month',
        'period_year_be',
        'period_half',
        'footer_overrides',
    ];

    protected $casts = [
        'period_month' => 'integer',
        'period_year_be' => 'integer',
        'footer_overrides' => 'array',
    ];

    public function periodLabel(): string
    {
        $monthName = Carbon::createFromDate(2000, max(1, min(12, (int) $this->period_month)), 1)
            ->locale(app()->getLocale())
            ->translatedFormat('F');

        return __('employee_working_summary.period_line', [
            'half' => EmployeeWorkingSummary::periodHalfLabels()[$this->period_half] ?? $this->period_half,
            'month' => $monthName,
            'year_be' => (int) $this->period_year_be,
        ]);
    }

    public static function periodHalfLabels(): array
    {
        return [
            self::PERIOD_FIRST => __('employee_working_summary.period_first_half'),
            self::PERIOD_SECOND => __('employee_working_summary.period_second_half'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function periodScopeLabels(): array
    {
        return [
            self::PERIOD_SCOPE_HALF => __('employee_working_summary.period_scope_half'),
            self::PERIOD_SCOPE_MONTH => __('employee_working_summary.period_scope_month'),
            self::PERIOD_SCOPE_YEAR => __('employee_working_summary.period_scope_year'),
            self::PERIOD_SCOPE_RANGE => __('employee_working_summary.period_scope_range'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function reportViewLabels(): array
    {
        return [
            self::REPORT_VIEW_EMPLOYEE => __('employee_working_summary.report_view_employee'),
            self::REPORT_VIEW_DAY => __('employee_working_summary.report_view_day'),
            self::REPORT_VIEW_MONTH => __('employee_working_summary.report_view_month'),
            self::REPORT_VIEW_YEAR => __('employee_working_summary.report_view_year'),
            self::REPORT_VIEW_UNIT => __('employee_working_summary.report_view_unit'),
        ];
    }
}
