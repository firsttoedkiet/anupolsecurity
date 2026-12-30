<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\DutyTime;
use App\Models\AttendanceReportSignature;
use App\Models\ClientLocation;
use App\Models\GeneralSetting;
use App\Models\Notification;
use App\Models\Scheduling;
use App\Models\User;
use App\Exports\AttendanceExport;
use App\Exports\LateAbsentReportSheetsExport;
use App\Exports\MissingCheckInExport;
use App\Services\AttendanceExportService;
use App\Services\LateAbsentReportExportService;
use App\Services\LateAbsentReportService;
use App\Services\MissingCheckInExportService;
use App\Services\MissingCheckInService;
use App\Services\SchedulingReplacementRowService;
use App\Services\AttendanceFineService;
use App\Services\GuardAttendanceCheckoutTimeService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use App\Services\ReplacementGuardAvailabilityService;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function __construct(
        protected SchedulingReplacementRowService $schedulingReplacementRowService,
        protected AttendanceFineService $attendanceFineService,
    ) {
    }

    /**
     * รายการ รปภ. ที่มีงานมอบหมายวันนี้ แต่ยังไม่ check-in
     * สำหรับ manager/owner ใช้ตามถูก
     */
    public function missingCheckIn(Request $request, MissingCheckInService $missingCheckInService)
    {
        if (! \Auth::user()->can('show attendance missing checkin')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $filters = $this->missingCheckInFiltersFromRequest($request);
        $pageData = $missingCheckInService->buildPageData($pid, $filters, auth()->user());
        $missingList = $pageData['missingList'];
        $today = $pageData['today'];

        $clients = collect();
        if (! in_array(auth()->user()->type, ['client'])) {
            $clients = User::where('parent_id', $pid)->where('type', 'client')->orderBy('name')->get(['id', 'name']);
        }
        $dutyTimes = $this->dutyTimesForFilter($pid);

        return view('attendances.missing-checkin', compact('missingList', 'today', 'clients', 'dutyTimes'));
    }

    public function exportMissingCheckInExcel(
        Request $request,
        MissingCheckInExportService $missingCheckInExportService
    ): BinaryFileResponse|\Illuminate\Http\RedirectResponse {
        if (! \Auth::user()->can('show attendance missing checkin')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'client' => ['nullable', 'integer'],
            'duty_time' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'in:not_yet,on_time,overtime'],
        ]);

        $filters = array_filter([
            'date' => $validated['date'] ?? null,
            'client' => isset($validated['client']) ? (int) $validated['client'] : null,
            'duty_time' => isset($validated['duty_time']) ? (int) $validated['duty_time'] : null,
            'status' => $validated['status'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $rows = $missingCheckInExportService->buildExportRows(parentId(), $filters, auth()->user());
        $datePart = ! empty($filters['date'])
            ? Carbon::parse($filters['date'])->format('Ymd')
            : now(config('app.timezone'))->format('Ymd');
        $filename = 'missing_checkin_'.$datePart.'_'.now(config('app.timezone'))->format('His').'.xlsx';

        return Excel::download(
            new MissingCheckInExport($rows),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * @return array{date?: string, client?: int, duty_time?: int, status?: string}
     */
    private function missingCheckInFiltersFromRequest(Request $request): array
    {
        return array_filter([
            'date' => $request->filled('date') ? $request->date : null,
            'client' => $request->filled('client') ? (int) $request->client : null,
            'duty_time' => $request->filled('duty_time') ? (int) $request->duty_time : null,
            'status' => $request->filled('status') ? $request->status : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * รายงานเช็คยอดมาสาย / ขาดงาน สำหรับหลังบ้าน
     */
    public function lateAbsentReport(Request $request, LateAbsentReportService $lateAbsentReportService)
    {
        if (! \Auth::user()->can('show attendance late absent report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $filters = $this->lateAbsentReportFiltersFromRequest($request);
        $pageData = $lateAbsentReportService->buildPageData($pid, $filters, auth()->user());

        $lateList = $pageData['lateList'];
        $absentList = $pageData['absentList'];
        $lateCheckInList = $pageData['lateCheckInList'];
        $earlyCheckoutList = $pageData['earlyCheckoutList'];
        $today = $pageData['today'];
        $holidayName = $pageData['holidayName'] ?? null;

        $clients = collect();
        if (! in_array(auth()->user()->type, ['client'])) {
            $clients = User::where('parent_id', $pid)->where('type', 'client')->orderBy('name')->get(['id', 'name']);
        }
        $dutyTimes = $this->dutyTimesForFilter($pid);

        return view('attendances.late-absent-report', compact(
            'lateList',
            'absentList',
            'lateCheckInList',
            'earlyCheckoutList',
            'today',
            'holidayName',
            'clients',
            'dutyTimes'
        ));
    }

    public function exportLateAbsentReportExcel(
        Request $request,
        LateAbsentReportExportService $lateAbsentReportExportService
    ): BinaryFileResponse|\Illuminate\Http\RedirectResponse {
        if (! \Auth::user()->can('show attendance late absent report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'client' => ['nullable', 'integer'],
            'duty_time' => ['nullable', 'integer'],
        ]);

        $filters = array_filter([
            'date' => $validated['date'] ?? null,
            'client' => isset($validated['client']) ? (int) $validated['client'] : null,
            'duty_time' => isset($validated['duty_time']) ? (int) $validated['duty_time'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $rowsByTab = $lateAbsentReportExportService->buildSheetRows(parentId(), $filters, auth()->user());
        $datePart = ! empty($filters['date'])
            ? Carbon::parse($filters['date'])->format('Ymd')
            : now(config('app.timezone'))->format('Ymd');
        $filename = 'late_absent_report_'.$datePart.'_'.now(config('app.timezone'))->format('His').'.xlsx';

        return Excel::download(
            new LateAbsentReportSheetsExport($rowsByTab),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * @return array{date?: string, client?: int, duty_time?: int}
     */
    private function lateAbsentReportFiltersFromRequest(Request $request): array
    {
        return array_filter([
            'date' => $request->filled('date') ? $request->date : null,
            'client' => $request->filled('client') ? (int) $request->client : null,
            'duty_time' => $request->filled('duty_time') ? (int) $request->duty_time : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    private function dutyTimesForFilter(int $parentId): \Illuminate\Support\Collection
    {
        return DutyTime::where('parent_id', $parentId)->orderBy('title')->get(['id', 'title']);
    }

    /**
     * รปภ.ที่ว่างในวันที่กำหนด — เช็คระดับกะ (ไม่ทับเวลางานกับกะของตารางนี้)
     */
    public function getAvailableReplacementGuards(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        if (!\Auth::user()->can('edit scheduling')) {
            return response()->json(['error' => __('Permission Denied.')], 403);
        }

        $schedulingId = (int) $request->input('scheduling_id');
        $date = $request->input('date', Carbon::now()->toDateString());
        $pid = parentId();

        $schedulingQuery = Scheduling::where('id', $schedulingId)
            ->where('parent_id', $pid)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date);
        if (auth()->user()->type === 'client') {
            $schedulingQuery->where('client', auth()->user()->id);
        }
        $scheduling = $schedulingQuery->first();

        if (!$scheduling) {
            return response()->json(['error' => __('Scheduling not found.')], 404);
        }

        $busyGuardIds = $availabilityService->getBusyGuardIdsForDateAndDuty(
            $pid,
            $date,
            (int) ($scheduling->duty_time ?? 0),
            null
        );

        $guards = User::where('parent_id', $pid)
            ->where('type', 'security guard')
            ->whereNotIn('id', $busyGuardIds)
            ->orderBy('name')
            ->get(['id', 'name', 'phone_number']);

        $shiftsByGuard = $availabilityService->getShiftsOnDateForGuards($pid, $date, $guards->pluck('id')->all());
        $guardsPayload = $guards->map(function ($g) use ($shiftsByGuard) {
            return [
                'id' => $g->id,
                'name' => $g->name,
                'phone_number' => $g->phone_number,
                'shifts_on_date' => $shiftsByGuard[$g->id] ?? [],
            ];
        })->values();

        return response()->json(['guards' => $guardsPayload]);
    }

    /**
     * เปลี่ยนรปภ.ใน scheduling (หาคนแทน) รองรับช่วงวันที่กำหนด
     */
    public function replaceAbsentGuard(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        if (!\Auth::user()->can('edit scheduling')) {
            return response()->json(['error' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'scheduling_id' => 'required|integer',
            'new_guard_id' => 'required|integer',
            'replacement_start_date' => 'required|date',
            'replacement_end_date' => 'required|date|after_or_equal:replacement_start_date',
        ]);

        $pid = parentId();
        $schedulingQuery = Scheduling::where('id', $request->scheduling_id)
            ->where('parent_id', $pid);
        if (auth()->user()->type === 'client') {
            $schedulingQuery->where('client', auth()->user()->id);
        }
        $scheduling = $schedulingQuery->first();

        if (!$scheduling) {
            return response()->json(['error' => __('Scheduling not found.')], 404);
        }

        $newGuard = User::where('id', $request->new_guard_id)
            ->where('parent_id', $pid)
            ->where('type', 'security guard')
            ->first();

        if (!$newGuard) {
            return response()->json(['error' => __('Guard not found.')], 404);
        }

        $repStart = $request->replacement_start_date;
        $repEnd = $request->replacement_end_date;
        $origStart = $scheduling->start_date;
        $origEnd = $scheduling->end_date;

        if ($repStart < $origStart || $repEnd > $origEnd) {
            return response()->json(['error' => __('Replacement date range must be within scheduling period.')], 422);
        }

        if ($availabilityService->guardHasShiftConflictForReplacementRange(
            $pid,
            (int) $newGuard->id,
            (int) $scheduling->id,
            $repStart,
            $repEnd,
            (int) ($scheduling->duty_time ?? 0),
            null
        )) {
            return response()->json(['error' => __('Guard already has assignment in this date range.')], 422);
        }

        $origGuardId = $scheduling->guard_id;

        if ($repStart === $origStart && $repEnd === $origEnd) {
            $scheduling->guard_id = $newGuard->id;
            $scheduling->is_replacement = true;
            $scheduling->replaced_guard_id = $origGuardId;
            $scheduling->replacement_assigned_at = Carbon::now(config('app.timezone'));
            $scheduling->save();
            $scheduling->refresh();
            $scheduling->load(['guards', 'clients', 'locationes', 'dutys.workingTime']);
            $this->sendReplacementNotifications($scheduling, $repStart);
        } else {
            $newScheduling = Scheduling::create([
                'guard_id' => $newGuard->id,
                'start_date' => $repStart,
                'end_date' => $repEnd,
                'client' => $scheduling->client,
                'location' => $scheduling->location,
                'duty_time' => $scheduling->duty_time,
                'notes' => $scheduling->notes,
                'parent_id' => $pid,
                'is_replacement' => true,
                'replaced_guard_id' => $origGuardId,
                'replacement_assigned_at' => Carbon::now(config('app.timezone')),
            ]);
            $newScheduling->load(['guards', 'clients', 'locationes', 'dutys.workingTime']);
            $this->sendReplacementNotifications($newScheduling, $repStart);

            if ($repStart === $origStart) {
                $scheduling->start_date = Carbon::parse($repEnd)->addDay()->toDateString();
                $scheduling->save();
            } elseif ($repEnd === $origEnd) {
                $scheduling->end_date = Carbon::parse($repStart)->subDay()->toDateString();
                $scheduling->save();
            } else {
                $scheduling->end_date = Carbon::parse($repStart)->subDay()->toDateString();
                $scheduling->save();
                Scheduling::create([
                    'guard_id' => $origGuardId,
                    'start_date' => Carbon::parse($repEnd)->addDay()->toDateString(),
                    'end_date' => $origEnd,
                    'client' => $scheduling->client,
                    'location' => $scheduling->location,
                    'duty_time' => $scheduling->duty_time,
                    'notes' => $scheduling->notes,
                    'parent_id' => $pid,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => __('Replaced successfully.'),
            'guard_name' => $newGuard->name,
        ]);
    }

    /**
     * ส่งแจ้งเตือนเมื่อมีการหาคนแทน (email, SMS, LINE)
     */
    private function sendReplacementNotifications(Scheduling $scheduling, string $date): void
    {
        $pid = $scheduling->parent_id;
        $setting = settings();

        $module = 'schedule_guard';
        $notification = Notification::where('parent_id', $pid)->where('module', $module)->first();
        if (!empty($notification)) {
            $notificationResponse = MessageReplace($notification, $scheduling->id);
            $datas = [
                'subject' => $notificationResponse['subject'],
                'message' => $notificationResponse['message'],
                'module' => $module,
                'logo' => $setting['company_logo'] ?? null,
            ];
            if ($notification->enabled_email == 1 && !empty($scheduling->clients->email)) {
                commonEmailSend($scheduling->clients->email, $datas);
            }
            if ($notification->enabled_sms == 1 && !empty($scheduling->clients->phone_number)) {
                $twilio_sid = getSettingsValByName('twilio_sid');
                if (!empty($twilio_sid)) {
                    send_twilio_msg($scheduling->clients->phone_number, $notificationResponse['sms_message']);
                }
            }
        }

        $module = 'assign_guard';
        $notification = Notification::where('parent_id', $pid)->where('module', $module)->first();
        if (!empty($notification)) {
            $notificationResponse = MessageReplace($notification, $scheduling->id);
            $datas = [
                'subject' => $notificationResponse['subject'],
                'message' => $notificationResponse['message'],
                'module' => $module,
                'logo' => $setting['company_logo'] ?? null,
            ];
            if ($notification->enabled_email == 1 && !empty($scheduling->guards->email)) {
                commonEmailSend($scheduling->guards->email, $datas);
            }
            if ($notification->enabled_sms == 1 && !empty($scheduling->guards->phone_number)) {
                $twilio_sid = getSettingsValByName('twilio_sid');
                if (!empty($twilio_sid)) {
                    send_twilio_msg($scheduling->guards->phone_number, $notificationResponse['sms_message']);
                }
            }
        }

        $guard = $scheduling->guards;
        if ($guard && !empty($guard->line_user_id)) {
            $dayName = Carbon::parse($date)->locale('en')->dayName;
            $duty = $scheduling->dutys;
            $fromTime = '-';
            $toTime = '-';
            if ($duty && $duty->relationLoaded('workingTime')) {
                foreach ($duty->workingTime as $slot) {
                    if ($slot->day === $dayName) {
                        $fromTime = $slot->from_time ? substr($slot->from_time, 0, 5) : '-';
                        $toTime = $slot->to_time ? substr($slot->to_time, 0, 5) : '-';
                        break;
                    }
                }
            } elseif ($duty) {
                $slot = \App\Models\DutyWorkingTime::where('duty_time_id', $duty->id)
                    ->where('day', $dayName)
                    ->where('parent_id', $pid)
                    ->first();
                if ($slot) {
                    $fromTime = $slot->from_time ? substr($slot->from_time, 0, 5) : '-';
                    $toTime = $slot->to_time ? substr($slot->to_time, 0, 5) : '-';
                }
            }
            try {
                $lineService = app(LineMessagingService::class);
                $templateService = app(LineMessageTemplateService::class);
                $dateFormatted = btDate(Carbon::parse($date, config('app.timezone')), 'd/m/Y');
                $message = $templateService->getReplacementAssignmentMessage($scheduling, $fromTime, $toTime, $dateFormatted);
                $lineService->pushForSecurityGuard($guard->line_user_id, $message);
            } catch (\Exception $e) {
                Log::error('Replace guard LINE notification error: ' . $e->getMessage(), [
                    'scheduling_id' => $scheduling->id,
                    'guard_id' => $guard->id,
                ]);
            }
        }
    }

    /**
     * ออกรายงานการลงเวลา (แบบกลางวัน/กลางคืน)
     */
    public function report(Request $request)
    {
        if (!\Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $today = Carbon::now()->toDateString();
        $dateFrom = $request->filled('date_from') ? $request->date_from : $today;
        $dateTo = $request->filled('date_to') ? $request->date_to : $today;
        if ($dateFrom > $dateTo) {
            $dateTo = $dateFrom;
        }

        $attendances_query = DB::table('attendances')
            ->select(
                'attendances.*',
                'user_clients.name as client_name',
                'user_guards.name as guard_name',
                'client_locations.location as location',
                'client_locations.site_name'
            )
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'attendances.client')
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'attendances.guard_id')
            ->leftJoin('client_locations', 'attendances.location', '=', 'client_locations.id')
            ->where('attendances.parent_id', $pid)
            ->whereDate('attendances.date', '>=', $dateFrom)
            ->whereDate('attendances.date', '<=', $dateTo);

        if (auth()->user()->type == 'client') {
            $attendances_query->where('attendances.client', auth()->user()->id);
        }
        if (auth()->user()->type == 'security guard') {
            $attendances_query->where('attendances.guard_id', auth()->user()->id);
        }
        if ($request->filled('client')) {
            $attendances_query->where('attendances.client', $request->client);
        }
        if ($request->filled('guard_id')) {
            $attendances_query->where('attendances.guard_id', $request->guard_id);
        }

        $attendances = $attendances_query->orderBy('attendances.date')->orderBy('attendances.start_time')->get();

        $dayShift = $attendances->filter(function ($a) {
            $start = $a->start_time ? substr($a->start_time, 0, 5) : '00:00';
            return $start < '12:00';
        })->values();

        $nightShift = $attendances->filter(function ($a) {
            $start = $a->start_time ? substr($a->start_time, 0, 5) : '00:00';
            return $start >= '12:00';
        })->values();

        $clientsForDept = User::where('parent_id', $pid)->where('type', 'client')->orderBy('name')->get(['id', 'name']);

        $departmentName = __('All');
        if ($request->filled('client')) {
            $client = $clientsForDept->firstWhere('id', (int) $request->client);
            $departmentName = $client ? $client->name : __('All');
        } elseif (auth()->user()->type == 'client') {
            $departmentName = auth()->user()->name;
        }

        $reportDateLabel = ($dateFrom !== $dateTo) ? dateFormat($dateFrom) . ' - ' . dateFormat($dateTo) : dateFormat($dateFrom);

        return view('attendances.report', compact('dayShift', 'nightShift', 'departmentName', 'reportDateLabel', 'dateFrom', 'dateTo'));
    }

    /**
     * แนบเอกสารรายงานการลงเวลาที่เซ็นแล้ว
     */
    public function uploadReportSigned(Request $request)
    {
        if (!\Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'signed_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        $pid = parentId();
        $clientId = $request->filled('client') ? (int) $request->client : null;
        $guardId = $request->filled('guard_id') ? (int) $request->guard_id : null;

        if (auth()->user()->type == 'client') {
            $clientId = auth()->user()->id;
        }
        if (auth()->user()->type == 'security guard') {
            $guardId = auth()->user()->id;
        }

        $file = $request->file('signed_attachment');
        $name = \Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('upload/attendance-report', $name, 'public');

        $record = AttendanceReportSignature::updateOrCreate(
            [
                'parent_id' => $pid,
                'date_from' => $request->date_from,
                'date_to' => $request->date_to,
                'client_id' => $clientId,
                'guard_id' => $guardId,
            ],
            [
                'signed_attachment' => $name,
                'uploaded_by' => auth()->id(),
            ]
        );

        $params = [
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];
        if ($request->filled('client')) {
            $params['client'] = $request->client;
        }
        if ($request->filled('guard_id')) {
            $params['guard_id'] = $request->guard_id;
        }

        return redirect()->route('attendance.report', $params)->with('success', __('แนบเอกสารเซ็นแล้วเรียบร้อย'));
    }

    /**
     * แนบเอกสารจากหน้า index - ระบุวันที่ตรวจเป็นชื่อไฟล์
     */
    public function uploadSignedFromIndex(Request $request)
    {
        if (!\Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'inspection_date' => 'required|date',
            'signed_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        $pid = parentId();
        $clientId = auth()->user()->type == 'client' ? auth()->user()->id : ($request->filled('client') ? (int) $request->client : null);
        $guardId = auth()->user()->type == 'security guard' ? auth()->user()->id : ($request->filled('guard_id') ? (int) $request->guard_id : null);

        $date = $request->inspection_date;
        $ext = $request->file('signed_attachment')->getClientOriginalExtension();
        $baseName = 'รายงานการลงเวลา_' . str_replace('-', '', $date);
        $fileName = $baseName . '.' . $ext;
        $path = 'upload/attendance-report';
        $fullPath = storage_path('app/public/' . $path);
        if (!is_dir($fullPath)) {
            \File::makeDirectory($fullPath, 0755, true);
        }
        $counter = 1;
        while (file_exists($fullPath . '/' . $fileName)) {
            $fileName = $baseName . '_' . $counter . '.' . $ext;
            $counter++;
        }

        $request->file('signed_attachment')->storeAs($path, $fileName, 'public');

        AttendanceReportSignature::create([
            'parent_id' => $pid,
            'inspection_date' => $date,
            'date_from' => $date,
            'date_to' => $date,
            'client_id' => $clientId,
            'guard_id' => $guardId,
            'signed_attachment' => $fileName,
            'original_filename' => $request->file('signed_attachment')->getClientOriginalName(),
            'uploaded_by' => auth()->id(),
        ]);

        return redirect()->route('attendance.index', $request->only(['date_from', 'date_to', 'client', 'guard_id']))->with('success', __('แนบเอกสารเซ็นแล้วเรียบร้อย'));
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $attendances_query = DB::table('attendances')
            ->select('attendances.*', 'user_clients.name as client_name', 'user_guards.name as guard_name', 'client_locations.location as location')
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'attendances.client')
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'attendances.guard_id')
            ->leftJoin('client_locations', 'attendances.location', '=', 'client_locations.id')
            ->where('attendances.parent_id', $pid);

        if (auth()->user()->type == 'client') {
            $attendances_query->where('attendances.client', auth()->user()->id);
        }
        if (auth()->user()->type == 'security guard') {
            $attendances_query->where('attendances.guard_id', auth()->user()->id);
        }

        if ($request->filled('date_from')) {
            $attendances_query->whereDate('attendances.date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $attendances_query->whereDate('attendances.date', '<=', $request->date_to);
        }
        if ($request->filled('client')) {
            $attendances_query->where('attendances.client', $request->client);
        }
        if ($request->filled('guard_id')) {
            $attendances_query->where('attendances.guard_id', $request->guard_id);
        }

        // TOR SYS-06: ค้น/เรียง server-side ทั้งตาราง (คิวรี join — ใช้คอลัมน์ qualify)
        $attendances = applyListSearchSort(
            $attendances_query,
            $request,
            [
                static function ($q, string $t): void {
                    $like = '%'.addcslashes($t, '%_\\').'%';
                    $q->orWhere('user_guards.name', 'like', $like)
                        ->orWhere('user_clients.name', 'like', $like)
                        ->orWhere('client_locations.location', 'like', $like);
                },
            ],
            ['attendances.date', 'attendances.start_time', 'attendances.end_time', 'user_guards.name', 'user_clients.name', 'attendances.id'],
            'attendances.id', 'desc'
        )->paginate(datatableListPerPage())->withQueryString();

        $attendanceModels = Attendance::query()
            ->whereIn('id', $attendances->getCollection()->pluck('id'))
            ->get()
            ->keyBy('id');

        $attendances->getCollection()->transform(function ($row) use ($attendanceModels, $pid) {
            $model = $attendanceModels->get($row->id);
            if ($model) {
                $fineParentId = (int) ($model->parent_id ?: $pid);
                $fines = $this->attendanceFineService->resolveFinesForAttendance($fineParentId, $model);
                $row->resolved_late_fine = $fines['late_fine'];
                $row->resolved_early_checkout_fine = $fines['early_checkout_fine'];

                $storedLate = (float) ($model->late_fine ?? 0);
                $storedEarly = Attendance::hasEarlyCheckoutFineColumn()
                    ? (float) ($model->early_checkout_fine ?? 0)
                    : 0.0;
                if (abs($storedLate - $fines['late_fine']) > 0.001
                    || abs($storedEarly - $fines['early_checkout_fine']) > 0.001) {
                    $model->late_fine = number_format($fines['late_fine'], 2, '.', '');
                    if (Attendance::hasEarlyCheckoutFineColumn()) {
                        $model->early_checkout_fine = number_format($fines['early_checkout_fine'], 2, '.', '');
                    }
                    $model->saveQuietly();
                }
            } else {
                $row->resolved_late_fine = (float) ($row->late_fine ?? 0);
                $row->resolved_early_checkout_fine = (float) ($row->early_checkout_fine ?? 0);
            }

            return $row;
        });

        $clients = collect();
        $guards = collect();
        if (!in_array(auth()->user()->type, ['client'])) {
            $clients = User::where('parent_id', $pid)->where('type', 'client')->orderBy('name')->get(['id', 'name']);
        }
        if (!in_array(auth()->user()->type, ['security guard'])) {
            $guards = User::where('parent_id', $pid)->where('type', 'security guard')->orderBy('name')->get(['id', 'name']);
        }

        $signedList = AttendanceReportSignature::where('parent_id', $pid)
            ->when(auth()->user()->type == 'client', fn ($q) => $q->where('client_id', auth()->user()->id))
            ->when(auth()->user()->type == 'security guard', fn ($q) => $q->where('guard_id', auth()->user()->id))
            ->whereNotNull('signed_attachment')
            ->orderByRaw('COALESCE(inspection_date, date_from) DESC')
            ->get();

        return view('attendances.index', compact('attendances', 'clients', 'guards', 'signedList'));
    }

    public function exportExcel(Request $request, AttendanceExportService $attendanceExportService): BinaryFileResponse|\Illuminate\Http\RedirectResponse
    {
        if (! \Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'client' => ['nullable', 'integer'],
            'guard_id' => ['nullable', 'integer'],
        ]);

        $filters = array_filter([
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'client' => isset($validated['client']) ? (int) $validated['client'] : null,
            'guard_id' => isset($validated['guard_id']) ? (int) $validated['guard_id'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        // ข้อมูลเวลาเข้างานเดือนละหลายหมื่นแถว ถ้าไม่กำหนดช่วงจะเกินหน่วยความจำของเซิร์ฟเวอร์
        if (empty($filters['date_from']) && empty($filters['guard_id']) && auth()->user()->type !== 'security guard') {
            return redirect()->back()->with('error', __('กรุณาเลือกวันที่เริ่มต้น แล้วกดค้นหาก่อนส่งออก Excel'));
        }
        @set_time_limit(180);

        $rows = $attendanceExportService->buildExportRows(parentId(), $filters, auth()->user());
        $filename = 'attendances_'.now(config('app.timezone'))->format('Ymd_His').'.xlsx';

        return Excel::download(
            new AttendanceExport($rows),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function create()
    {
        if (\Auth::user()->can('create attendance')) {
            $clients = User::where('parent_id', parentId())->where('type', 'client')->get()->pluck('name', 'id');
            $clients->prepend(__('Select Client'), '');
            $guards = User::where('parent_id', parentId())->where('type', 'security guard')->get()->pluck('name', 'id');
            $guards->prepend(__('Select Guard'), '');
            return view('attendances.create', compact('clients', 'guards'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create attendance')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'guard_id' => 'required',
                    'date' => 'required',
                    'start_time' => 'nullable|date_format:H:i',
                    'end_time' => 'nullable|date_format:H:i',
                    'client' => 'required',
                    'location' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $attendance = new Attendance();
            $attendance->guard_id = $request->guard_id;
            $attendance->date = $request->date;
            $attendance->start_time = $request->filled('start_time') ? $request->start_time : null;
            $attendance->end_time = $request->filled('end_time') ? $request->end_time : null;
            $attendance->client = $request->client;
            $attendance->location = $request->location;
            $attendance->notes = $request->notes;
            $attendance->parent_id = parentId();
            $attendance->check_in_latitude = $request->check_in_latitude;
            $attendance->check_in_longitude = $request->check_in_longitude;
            $attendance->check_out_latitude = $request->check_out_latitude;
            $attendance->check_out_longitude = $request->check_out_longitude;

            if ($request->hasFile('check_in_photo')) {
                $file = $request->file('check_in_photo');
                $fileName = 'checkin_' . $request->guard_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/attendance', $fileName, 'public');
                \App\Jobs\OptimizeCheckInPhoto::dispatch('public', 'upload/attendance/' . $fileName);
                $attendance->check_in_photo = $fileName;
            }
            if ($request->hasFile('check_out_photo')) {
                $file = $request->file('check_out_photo');
                $fileName = 'checkout_' . $request->guard_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/attendance', $fileName, 'public');
                \App\Jobs\OptimizeCheckInPhoto::dispatch('public', 'upload/attendance/' . $fileName);
                $attendance->check_out_photo = $fileName;
            }

            $attendance->save();


            $module = 'attendance_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $attendance->id);

                $datas = [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module'  => $module,
                    'logo'    => $setting['company_logo'],
                ];

                $ownerEmail = User::find($request->guard_id)->email;
                $inspectorEmail = User::find($request->client)->email;
                if ($notification->enabled_email == 1) {
                    $to = [$ownerEmail, $inspectorEmail];
                    $response = commonEmailSend($to, $datas);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }

                if ($notification->enabled_sms == 1) {
                    $twilio_sid = getSettingsValByName('twilio_sid');

                    $ownerPhoneNo = User::find($request->guard_id)->phone_number;
                    if (!empty($twilio_sid)) {
                        send_twilio_msg($ownerPhoneNo, $notificationResponse['sms_message']);
                    }

                    $inspectorPhoneNo = User::find($request->client)->phone_number;
                    if (!empty($twilio_sid)) {
                        send_twilio_msg($inspectorPhoneNo, $notificationResponse['sms_message']);
                    }
                }
            }

            return redirect()->route('attendance.index')->with('success', __('Attendances successfully created.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show($id)
    {
        if (\Auth::user()->can('manage attendance')) {
            $id = decrypt($id);
            $attendance = Attendance::findOrFail($id);
            $guard = User::find($attendance->guard_id);
            $client = User::find($attendance->client);
            $location = ClientLocation::find($attendance->location);

            return view('attendances.show', compact('attendance', 'guard', 'client', 'location'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function edit($id)
    {
        if (\Auth::user()->can('edit attendance')) {
            $id = decrypt($id);
            $attendance = Attendance::findOrFail($id);
            $clients = User::where('parent_id', parentId())->where('type', 'client')->get()->pluck('name', 'id');
            $clients->prepend(__('Select Client'), '');
            $guards = User::where('parent_id', parentId())->where('type', 'security guard')->get()->pluck('name', 'id');
            $guards->prepend(__('Select Guard'), '');
            $location = ClientLocation::where('parent_id', parentId())->get()->pluck('location', 'id');
            $location->prepend(__('Select Location'), '');

            return view('attendances.edit', compact('attendance', 'clients', 'guards', 'location'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit attendance')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'guard_id' => 'required',
                    'date' => 'required',
                    'start_time' => 'nullable|date_format:H:i',
                    'end_time' => 'nullable|date_format:H:i',
                    'client' => 'required',
                    'location' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);
            $attendance = Attendance::findOrFail($id);
            $attendance->guard_id = $request->guard_id;
            $attendance->date = $request->date;
            $attendance->start_time = $request->filled('start_time') ? $request->start_time : null;
            $attendance->end_time = $request->filled('end_time') ? $request->end_time : null;
            $attendance->client = $request->client;
            $attendance->location = $request->location;
            $attendance->notes = $request->notes;
            $attendance->check_in_latitude = $request->check_in_latitude;
            $attendance->check_in_longitude = $request->check_in_longitude;
            $attendance->check_out_latitude = $request->check_out_latitude;
            $attendance->check_out_longitude = $request->check_out_longitude;

            if ($request->hasFile('check_in_photo')) {
                $file = $request->file('check_in_photo');
                $fileName = 'checkin_' . $request->guard_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/attendance', $fileName, 'public');
                \App\Jobs\OptimizeCheckInPhoto::dispatch('public', 'upload/attendance/' . $fileName);
                $attendance->check_in_photo = $fileName;
            }
            if ($request->hasFile('check_out_photo')) {
                $file = $request->file('check_out_photo');
                $fileName = 'checkout_' . $request->guard_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/attendance', $fileName, 'public');
                \App\Jobs\OptimizeCheckInPhoto::dispatch('public', 'upload/attendance/' . $fileName);
                $attendance->check_out_photo = $fileName;
            }

            $attendance->save();
            return redirect()->route('attendance.index')->with('success', __('Attendances successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete attendance')) {
            $id = decrypt($id);
            $attendance = Attendance::findOrFail($id);
            $attendance->delete();
            return redirect()->route('attendance.index')->with('success', __('Attendances successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function clientLocation(Request $request)
    {
        $client = User::find($request->value);
        $locations = $client->clients->location;
        $location = [];
        foreach ($locations as $key => $value) {
            $location[$value->id] = $value->location;
        }
        $response = [
            'status' => true,
            'location' => $location,
        ];
        return response()->json($response);
    }

    public function punch(Request $request)
    {
        $message = '';
        if ($request->type == 'in') {
            $Scheduling = Scheduling::where('guard_id', auth()->user()->id)
                ->whereDate('start_date', '<=', now())
                ->whereDate('end_date', '>=', now())
                ->OrderBy('start_date', 'desc')->first();
            if (!empty($Scheduling)) {
                $Attendance = new Attendance();
                $Attendance->guard_id = auth()->user()->id;
                $Attendance->client = $Scheduling->client;
                $Attendance->location = $Scheduling->location;
                $Attendance->date = now();
                $Attendance->start_time = now();
                $Attendance->end_time = null;
                $Attendance->notes = '';
                $Attendance->parent_id = parentId();
                $Attendance->save();
                $message = __('Clock In Successfully');
            } else {
                return redirect()->back()->with('error', __('Schedule Not Found.'));
            }
        }
        if ($request->type == 'out') {
            $Attendance = Attendance::find($request->aid);
            $Attendance->end_time = app(GuardAttendanceCheckoutTimeService::class)
                ->resolveEndTimeForCheckout($Attendance);
            $Attendance->save();
            $message = __('Clock Out Successfully');
        }
        return redirect()->back()->with('success', $message);
    }
}
