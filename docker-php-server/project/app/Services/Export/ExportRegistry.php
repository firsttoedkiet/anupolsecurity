<?php

namespace App\Services\Export;

use App\Exports\AttendanceExport;
use App\Exports\LateAbsentReportSheetsExport;
use App\Exports\MissingCheckInExport;
use App\Exports\UserTimeAttendanceExport;
use App\Models\User;
use App\Services\AttendanceExportService;
use App\Services\LateAbsentReportExportService;
use App\Services\MissingCheckInExportService;
use App\Services\UserTimeAttendanceExportService;
use Illuminate\Http\Request;

/**
 * Whitelist ของ export ที่รันเบื้องหลังได้ (TOR SYS-06)
 * key = module ในตาราง export_jobs — ปิดไม่ให้ module อื่นเริ่มงานผ่าน route
 */
class ExportRegistry
{
    /**
     * @return array<string, array{label:string, permission:string, filters:callable, build:callable}>
     */
    public static function modules(): array
    {
        return [
            'attendance' => [
                'label' => 'บันทึกการเข้างาน (Guard Attendance)',
                'permission' => 'manage attendance',
                'filters' => function (Request $request): array {
                    return array_filter([
                        'date_from' => $request->filled('date_from') ? (string) $request->date_from : null,
                        'date_to' => $request->filled('date_to') ? (string) $request->date_to : null,
                        'client' => $request->filled('client') ? (int) $request->client : null,
                        'guard_id' => $request->filled('guard_id') ? (int) $request->guard_id : null,
                    ], fn ($v) => $v !== null && $v !== '');
                },
                'build' => function (int $parentId, array $filters, User $user): array {
                    $rows = app(AttendanceExportService::class)->buildExportRows($parentId, $filters, $user);

                    return [
                        new AttendanceExport($rows),
                        'attendances_'.now(config('app.timezone'))->format('Ymd_His').'.xlsx',
                    ];
                },
            ],
            'user-time-attendance' => [
                'label' => 'เวลาทำงานรายบุคคล (User Time Attendance)',
                'permission' => 'manage user time attendance',
                'filters' => function (Request $request): array {
                    $filters = array_filter([
                        'date_from' => $request->filled('date_from') ? (string) $request->date_from : null,
                        'date_to' => $request->filled('date_to') ? (string) $request->date_to : null,
                        'user_id' => $request->filled('user_id') ? (int) $request->user_id : null,
                    ], fn ($v) => $v !== null && $v !== '');

                    if ($user = $request->user()) {
                        if ($user->type === 'security guard') {
                            $filters['user_id'] = (int) $user->id;
                        }
                    }

                    return $filters;
                },
                'build' => function (int $parentId, array $filters, User $user): array {
                    $rows = app(UserTimeAttendanceExportService::class)->buildExportRows($parentId, $filters);

                    return [
                        new UserTimeAttendanceExport($rows),
                        'user_time_attendance_'.now(config('app.timezone'))->format('Ymd_His').'.xlsx',
                    ];
                },
            ],
            'missing-checkin' => [
                'label' => 'รายงานยังไม่ลงเวลา (Missing Check-in)',
                'permission' => 'show attendance missing checkin',
                'filters' => function (Request $request): array {
                    return array_filter([
                        'date' => $request->filled('date') ? (string) $request->date : null,
                        'client' => $request->filled('client') ? (int) $request->client : null,
                        'duty_time' => $request->filled('duty_time') ? (int) $request->duty_time : null,
                        'status' => $request->filled('status') ? (string) $request->status : null,
                    ], fn ($v) => $v !== null && $v !== '');
                },
                'build' => function (int $parentId, array $filters, User $user): array {
                    $rows = app(MissingCheckInExportService::class)->buildExportRows($parentId, $filters, $user);
                    $datePart = ! empty($filters['date'])
                        ? \Carbon\Carbon::parse($filters['date'])->format('Ymd')
                        : now(config('app.timezone'))->format('Ymd');

                    return [
                        new MissingCheckInExport($rows),
                        'missing_checkin_'.$datePart.'_'.now(config('app.timezone'))->format('His').'.xlsx',
                    ];
                },
            ],
            'late-absent-report' => [
                'label' => 'รายงานสาย/ขาดงาน (Late & Absent)',
                'permission' => 'show attendance late absent report',
                'filters' => function (Request $request): array {
                    return array_filter([
                        'date' => $request->filled('date') ? (string) $request->date : null,
                        'client' => $request->filled('client') ? (int) $request->client : null,
                        'duty_time' => $request->filled('duty_time') ? (int) $request->duty_time : null,
                    ], fn ($v) => $v !== null && $v !== '');
                },
                'build' => function (int $parentId, array $filters, User $user): array {
                    $rowsByTab = app(LateAbsentReportExportService::class)->buildSheetRows($parentId, $filters, $user);
                    $datePart = ! empty($filters['date'])
                        ? \Carbon\Carbon::parse($filters['date'])->format('Ymd')
                        : now(config('app.timezone'))->format('Ymd');

                    return [
                        new LateAbsentReportSheetsExport($rowsByTab),
                        'late_absent_report_'.$datePart.'_'.now(config('app.timezone'))->format('His').'.xlsx',
                    ];
                },
            ],
        ];
    }

    public static function has(string $module): bool
    {
        return isset(self::modules()[$module]);
    }

    public static function get(string $module): ?array
    {
        return self::modules()[$module] ?? null;
    }
}
