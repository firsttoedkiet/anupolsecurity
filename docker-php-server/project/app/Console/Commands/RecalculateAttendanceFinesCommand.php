<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceFineService;
use Illuminate\Console\Command;

class RecalculateAttendanceFinesCommand extends Command
{
    protected $signature = 'attendance:recalculate-fines
                            {--guard= : ชื่อหรือ user_id ของ รปภ.}
                            {--date-from= : วันที่เริ่ม (Y-m-d)}
                            {--date-to= : วันที่สิ้นสุด (Y-m-d)}
                            {--dry-run : แสดงผลอย่างเดียว ไม่บันทึก DB}';

    protected $description = 'คำนวณค่าปรับมาสาย/ออกก่อนเวลาใหม่ตามกะจริง (หลัง import DB หรือแก้ logic)';

    public function handle(AttendanceFineService $attendanceFineService): int
    {
        $guardOpt = $this->option('guard');
        $dateFrom = $this->option('date-from');
        $dateTo = $this->option('date-to');
        $dryRun = (bool) $this->option('dry-run');

        $query = Attendance::query()->whereNotNull('start_time');

        if ($guardOpt) {
            if (ctype_digit((string) $guardOpt)) {
                $query->where('guard_id', (int) $guardOpt);
            } else {
                $user = User::query()
                    ->where('type', 'security guard')
                    ->where('name', 'like', '%'.$guardOpt.'%')
                    ->first();
                if (! $user) {
                    $this->error('ไม่พบ รปภ.: '.$guardOpt);

                    return self::FAILURE;
                }
                $query->where('guard_id', $user->id);
            }
        }

        if ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        }

        $rows = $query->orderBy('id')->get();
        if ($rows->isEmpty()) {
            $this->info('ไม่พบรายการ');

            return self::SUCCESS;
        }

        $updated = 0;
        foreach ($rows as $attendance) {
            $parentId = (int) $attendance->parent_id;
            $fines = $attendanceFineService->resolveFinesForAttendance($parentId, $attendance);
            $oldLate = (float) ($attendance->late_fine ?? 0);
            $oldEarly = Attendance::hasEarlyCheckoutFineColumn()
                ? (float) ($attendance->early_checkout_fine ?? 0)
                : 0.0;

            if ($oldLate === $fines['late_fine'] && $oldEarly === $fines['early_checkout_fine']) {
                continue;
            }

            $this->line(sprintf(
                'id=%d date=%s %s-%s late %.2f→%.2f early %.2f→%.2f',
                $attendance->id,
                $attendance->date,
                substr((string) $attendance->start_time, 0, 5),
                $attendance->end_time ? substr((string) $attendance->end_time, 0, 5) : '-',
                $oldLate,
                $fines['late_fine'],
                $oldEarly,
                $fines['early_checkout_fine']
            ));

            if (! $dryRun) {
                $attendance->late_fine = number_format($fines['late_fine'], 2, '.', '');
                if (Attendance::hasEarlyCheckoutFineColumn()) {
                    $attendance->early_checkout_fine = number_format($fines['early_checkout_fine'], 2, '.', '');
                }
                $attendance->save();
            }
            $updated++;
        }

        $this->info(($dryRun ? '[dry-run] ' : '')."อัปเดต {$updated} รายการจาก {$rows->count()} รายการ");

        return self::SUCCESS;
    }
}
