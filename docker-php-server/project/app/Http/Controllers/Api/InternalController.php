<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Scheduling;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class InternalController extends Controller
{
    /** นาทีก่อนเริ่มงานที่ส่งแจ้งเตือน (ช่วง 10–16 นาที เพื่อให้ cron 1 วินาที ส่งครั้งเดียว) */
    private const REMINDER_WINDOW_MIN_START = 10;

    private const REMINDER_WINDOW_MIN_END = 15;

    /** Cache TTL นาที (กันส่งซ้ำ) */
    private const REMINDER_CACHE_TTL_MINUTES = 60;

    public function __construct(
        protected LineMessagingService $lineMessagingService,
        protected LineMessageTemplateService $lineMessageTemplateService
    ) {
    }

    /**
     * Health check สำหรับ scheduler
     */
    public function health(): JsonResponse
    {
        return response()->json(['ok' => true]);
    }

    /**
     * แจ้งเตือนการลงเวลาให้ security guard ตามตาราง schedulings (ใกล้ถึงเวลาจัดสรรจาก duty_working_times)
     */
    public function attendanceReminder(): JsonResponse
    {
        $now = Carbon::now('Asia/Bangkok');
        $today = $now->toDateString();
        $dayName = $now->locale('en')->dayName;
        $windowStart = $now->copy()->addMinutes(self::REMINDER_WINDOW_MIN_START)->format('H:i');
        $windowEnd = $now->copy()->addMinutes(self::REMINDER_WINDOW_MIN_END)->format('H:i');

        $schedulings = Scheduling::where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->with(['guards', 'locationes', 'dutys.workingTime'])
            ->get();

        $sent = 0;
        foreach ($schedulings as $scheduling) {
            $guard = $scheduling->guards;
            if (!$guard || $guard->type !== 'security guard' || empty($guard->line_user_id)) {
                continue;
            }

            $duty = $scheduling->dutys;
            if (!$duty || !$duty->relationLoaded('workingTime')) {
                continue;
            }

            foreach ($duty->workingTime as $slot) {
                if ($slot->day !== $dayName) {
                    continue;
                }
                $fromTime = $slot->from_time ? substr($slot->from_time, 0, 5) : null;
                if (!$fromTime || $fromTime < $windowStart || $fromTime > $windowEnd) {
                    continue;
                }

                $cacheKey = 'scheduling_reminder_sent_' . $scheduling->id . '_' . $fromTime . '_' . $today;
                if (Cache::has($cacheKey)) {
                    continue;
                }

                try {
                    $toTime = $slot->to_time ? substr($slot->to_time, 0, 5) : '-';
                    $message = $this->lineMessageTemplateService->getSchedulingReminderMessage(
                        $scheduling,
                        $fromTime,
                        $toTime
                    );
                    $this->lineMessagingService->pushForSecurityGuard($guard->line_user_id, $message, 'cron:scheduling-reminder', 'scheduling_reminder');
                    Cache::put($cacheKey, true, now()->addMinutes(self::REMINDER_CACHE_TTL_MINUTES));
                    $sent++;
                } catch (\Exception $e) {
                    Log::error('Scheduling reminder LINE error: ' . $e->getMessage(), [
                        'scheduling_id' => $scheduling->id,
                        'guard_id' => $guard->id,
                    ]);
                }
            }
        }

        return response()->json([
            'ok' => true,
            'reminders_sent' => $sent,
            'window' => $windowStart . '–' . $windowEnd,
            'day' => $dayName,
        ]);
    }

    /**
     * แจ้งเตือน LINE ไป manager/owner กรณีเช็คยอดมาสาย / เช็คยอดขาดงาน
     * Query: force=1 เพื่อทดสอบโดยไม่รอเวลา
     */
    public function lateAbsentNotify(): JsonResponse
    {
        $force = request()->boolean('force') || request()->input('force') === '1';
        Artisan::call('notify:late-absent-line', ['--force' => $force]);
        return response()->json(['ok' => true, 'force' => $force]);
    }

    /** SQL backup — เรียกจาก node-scheduler ทุกตี 2 */
    public function databaseBackup(): JsonResponse
    {
        $exitCode = Artisan::call('db:backup');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            Log::error('Database backup failed via internal API', ['output' => $output]);

            return response()->json(['ok' => false, 'output' => $output], 500);
        }

        return response()->json(['ok' => true, 'output' => $output]);
    }

    /** แจ้งเตือนการตลาดรายวัน (MK-07: ดีลค้าง, นัดติดตาม, นัดเยี่ยมลูกค้า, สัญญาใกล้หมดอายุ) — เรียกจาก node-scheduler ทุก 08:00 น. */
    public function marketingFollowupAlerts(): JsonResponse
    {
        $exitCode = Artisan::call('marketing:send-followup-alerts');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            Log::error('Marketing followup alerts failed via internal API', ['output' => $output]);

            return response()->json(['ok' => false, 'output' => $output], 500);
        }

        return response()->json(['ok' => true, 'output' => $output]);
    }

    /** สรุปเอกสารค้างอนุมัติให้ผู้บริหารทาง LINE (#30) — เรียกจาก node-scheduler ทุก 09:00 น. */
    public function executiveLineDigest(): JsonResponse
    {
        $exitCode = Artisan::call('line:executive-digest');

        return response()->json(['ok' => $exitCode === 0, 'output' => trim(Artisan::output())], $exitCode === 0 ? 200 : 500);
    }

    /** ปรับสถานะและแจ้งเตือนบทบาทที่มอบชั่วคราว (#22) — เรียกจาก node-scheduler ทุก 5 นาที */
    public function syncRoleDelegations(): JsonResponse
    {
        $exitCode = Artisan::call('delegations:sync-status');

        return response()->json(['ok' => $exitCode === 0, 'output' => trim(Artisan::output())], $exitCode === 0 ? 200 : 500);
    }
}
