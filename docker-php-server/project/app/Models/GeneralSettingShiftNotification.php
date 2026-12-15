<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneralSettingShiftNotification extends Model
{
    protected $table = 'general_setting_shift_notifications';

    protected $fillable = [
        'parent_id',
        'duty_time_id',
        'lineup_notify',
        'normal_notify',
        'late_notify',
        'absent_notify',
    ];

    public function dutyTime(): BelongsTo
    {
        return $this->belongsTo(DutyTime::class, 'duty_time_id');
    }

    /**
     * ดึงค่าเวลาแจ้งเตือนสำหรับ duty_time_id
     * ถ้าไม่มี config จะ derive จาก from_time ของกะ (เริ่มกะ +6 นาที = มาสาย)
     * ถ้าไม่มี from_time ด้วย ค่อย fallback general_settings เช้า/กลางคืน
     */
    public static function getNotifyTimesForDutyTime(int $dutyTimeId, int $parentId, ?string $fromTime = null): array
    {
        $row = self::where('duty_time_id', $dutyTimeId)
            ->where('parent_id', $parentId)
            ->first();

        if ($row) {
            return [
                'lineup_notify' => self::normalizeTime($row->lineup_notify),
                'normal_notify' => self::normalizeTime($row->normal_notify),
                'late_notify' => self::normalizeTime($row->late_notify),
                'absent_notify' => self::normalizeTime($row->absent_notify),
            ];
        }

        $fromHi = self::normalizeTime($fromTime !== null ? substr($fromTime, 0, 5) : '');
        if ($fromHi !== '') {
            $derived = self::deriveNotifyTimesFromShiftStart($fromHi);
            if ($derived !== null) {
                return $derived;
            }
        }

        $settings = GeneralSetting::getForParent($parentId);
        $isMorning = $fromTime === null || substr($fromTime, 0, 5) < '12:00';

        $prefix = $isMorning ? 'shift_morning_' : 'shift_night_';

        return [
            'lineup_notify' => self::normalizeTime($settings[$prefix . 'lineup_notify'] ?? ''),
            'normal_notify' => self::normalizeTime($settings[$prefix . 'normal_notify'] ?? ''),
            'late_notify' => self::normalizeTime($settings[$prefix . 'late_notify'] ?? ''),
            'absent_notify' => self::normalizeTime($settings[$prefix . 'absent_notify'] ?? ''),
        ];
    }

    /**
     * @return array{lineup_notify: string, normal_notify: string, late_notify: string, absent_notify: string}|null
     */
    public static function deriveNotifyTimesFromShiftStart(string $fromHi): ?array
    {
        $fromHi = self::normalizeTime($fromHi);
        if ($fromHi === '') {
            return null;
        }

        $parts = explode(':', $fromHi);
        $total = ((int) $parts[0] * 60) + (int) $parts[1];
        $fmt = static function (int $mins): string {
            $mins = ($mins % 1440 + 1440) % 1440;

            return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
        };

        return [
            'lineup_notify' => $fmt($total - 15),
            'normal_notify' => $fromHi,
            'late_notify' => $fmt($total + 6),
            'absent_notify' => $fmt($total + 30),
        ];
    }

    public static function normalizeTime(?string $t): string
    {
        if (empty($t)) {
            return '';
        }
        $parts = explode(':', trim($t));
        $h = str_pad((int) ($parts[0] ?? 0), 2, '0', STR_PAD_LEFT);
        $m = str_pad((int) ($parts[1] ?? 0), 2, '0', STR_PAD_LEFT);

        return $h . ':' . $m;
    }
}
