<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

use App\Models\Concerns\AuditableChanges;

class GeneralSetting extends Model
{
    use AuditableChanges;
    protected $table = 'general_settings';

    protected $fillable = [
        'parent_id',
        'rate_fine',
        'rate_fine_early_checkout',
        'rate_hourly',
        'rate_ot',
        'shift_morning_lineup_notify',
        'shift_morning_normal_notify',
        'shift_morning_late_notify',
        'shift_morning_absent_notify',
        'shift_night_lineup_notify',
        'shift_night_normal_notify',
        'shift_night_late_notify',
        'shift_night_absent_notify',
        'check_spot_max_minutes',
        'check_spot_min_interval_minutes',
        'replacement_grace_minutes',
        'withdraw_office_monthly_max',
        'withdraw_new_weekly_max',
        'withdraw_new_phase_max',
        'expiry_warn_days',
        'leave_types',
        'banks',
        'document_types',
        'holidays',
        'holiday_work_positions',
        'min_profit_percent',
        'line_alert_levels',
        'executive_line_alert_config',
        'account_types',
        'payment_methods',
        'work_days',
        'work_hours',
        'twofa_required_roles',
        'holiday_pay_rules',
        'place_types',
        'lead_channels',
        'warehouse_emergency_po_approval_days',
        'warehouse_count_reminder_day',
        'warehouse_count_reminder_last_month',
        'warehouse_default_second_hand_id',
        'warehouse_pre_reorder_multiplier',
        'requisition_deduction_weekly_cap',
        'requisition_deduction_monthly_cap',
        'notify_hr_on_site_requisition',
    ];

    protected $casts = [
        'rate_fine' => 'decimal:2',
        'rate_fine_early_checkout' => 'decimal:2',
        'rate_hourly' => 'decimal:2',
        'rate_ot' => 'decimal:2',
    ];

    public static function getForParent(int $parentId): array
    {
        $row = self::where('parent_id', $parentId)->first();
        $defaults = (new self)->getAttributeNamesWithDefaults();
        if (! $row) {
            return $defaults;
        }

        $merged = $defaults;
        foreach (array_keys($defaults) as $key) {
            if (! Schema::hasColumn((new self)->getTable(), $key)) {
                continue;
            }
            $value = $row->getAttribute($key);
            if ($value !== null) {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    protected function getAttributeNamesWithDefaults(): array
    {
        return [
            'rate_fine' => '0',
            'rate_fine_early_checkout' => '50',
            'rate_hourly' => '0',
            'rate_ot' => '0',
            'shift_morning_lineup_notify' => '06:30',
            'shift_morning_normal_notify' => '06:55',
            'shift_morning_late_notify' => '07:06',
            'shift_morning_absent_notify' => '07:30',
            'shift_night_lineup_notify' => '18:30',
            'shift_night_normal_notify' => '18:55',
            'shift_night_late_notify' => '19:06',
            'shift_night_absent_notify' => '19:30',
            'check_spot_max_minutes' => '30',
            'check_spot_min_interval_minutes' => '60',
            'replacement_grace_minutes' => '60',
            'withdraw_office_monthly_max' => '4',
            'withdraw_new_weekly_max' => '7',
            'withdraw_new_phase_max' => '7',
            'expiry_warn_days' => '7',
            'leave_types' => null,
            'banks' => null,
            'document_types' => null,
            'holidays' => null,
            'holiday_work_positions' => null,
            'min_profit_percent' => null,
            'line_alert_levels' => null,
            'account_types' => null,
            'payment_methods' => null,
            'work_days' => null,
            'work_hours' => null,
            'twofa_required_roles' => null,
            'holiday_pay_rules' => null,
            'place_types' => null,
            'lead_channels' => null,
        ];
    }
}
