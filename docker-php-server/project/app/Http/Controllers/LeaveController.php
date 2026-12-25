<?php

namespace App\Http\Controllers;

use App\Exports\LeaveExport;
use App\Models\Leave;
use App\Models\Notification;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\LeaveApplicantService;
use App\Services\LeaveService;
use App\Services\LeaveSignatureImageService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use App\Services\ReplacementGuardAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LeaveController extends Controller
{
    public function __construct(
        protected LeaveSignatureImageService $leaveSignatureImageService,
        protected LeaveApplicantService $leaveApplicantService,
        protected LeaveService $leaveService,
    ) {
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage leave')) {
            return $this->renderLeaveIndex($request, false);
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function exportExcel(Request $request): BinaryFileResponse|\Illuminate\Http\RedirectResponse
    {
        if (! \Auth::user()->can('manage leave')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate($this->leaveService->indexFilterRules());
        $todayOnly = $request->input('scope') === 'today';
        $rows = $this->leaveService->buildExportRows(parentId(), auth()->user(), $validated, $todayOnly);
        $prefix = $todayOnly ? 'leave_today_' : 'leaves_';
        $filename = $prefix.now(config('app.timezone'))->format('Ymd_His').'.xlsx';
        $sheetTitle = $todayOnly ? __('Today Leaves') : __('Leaves');

        return Excel::download(
            new LeaveExport($rows, $sheetTitle),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function create()
    {
        if (\Auth::user()->can('create leave')) {
            $user = auth()->user();
            $canSelectApplicant = $this->leaveApplicantService->canSelectOtherApplicants($user);
            $applicants = $canSelectApplicant
                ? $this->leaveService->applicantsForSelect(parentId())
                : [];
            $guardInfo = [];
            if (! $canSelectApplicant && $this->leaveApplicantService->isEligibleApplicant($user)) {
                $guardInfo = $this->leaveApplicantService->resolveApplicantProfile(parentId(), $user->id);
            }

            return view('leave.create', compact('applicants', 'guardInfo', 'canSelectApplicant'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /**
     * ดึงข้อมูลเจ้าหน้าที่เพื่อแสดงในฟอร์มใบลา
     */
    public function getGuardDetails($guardId)
    {
        if (!\Auth::user()->can('create leave') && !\Auth::user()->can('edit leave')) {
            return response()->json(['error' => __('Permission Denied.')], 403);
        }
        $guardId = (int) $guardId;
        try {
            $this->leaveApplicantService->findEligibleApplicantOrFail(parentId(), $guardId);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => __('Guard not found.')], 404);
        }

        return response()->json($this->leaveApplicantService->resolveApplicantProfile(parentId(), $guardId));
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create leave')) {
            $pid = parentId();
            $authUser = auth()->user();
            $rules = $this->leaveService->storeValidationRules($request);
            if ($this->leaveApplicantService->canSelectOtherApplicants($authUser)) {
                $rules['guard_id'] = 'required|integer';
            }
            $validator = \Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }

            $applicantId = $this->leaveService->resolveApplicantIdForStore($authUser, $request, $pid);
            $request->merge(['guard_id' => $applicantId]);

            $leave = new Leave();
            $leave->status = ! empty($request->status) ? $request->status : 'Pending';
            $leave->parent_id = $pid;
            $this->leaveService->fillLeaveFromRequest($leave, $request);
            if (! \Auth::user()->can('leave approve')) {
                $leave->status = 'Pending';
            }

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $fileName = 'leave_' . $leave->guard_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/leave', $fileName, 'public');
                $leave->attachment = $fileName;
            }

            $leave->save();


            $module = 'leave_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $leave->id);
                $datas = [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module'  => $module,
                    'logo'    => $setting['company_logo'],
                ];


                if ($notification->enabled_email == 1) {
                    $to = $leave->guards->email;
                    $response = commonEmailSend($to, $datas);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }
                if ($notification->enabled_sms == 1 && !empty($leave->guards->phone_number)) {
                    $twilio_sid = getSettingsValByName('twilio_sid');
                    if (!empty($twilio_sid)) {
                        send_twilio_msg($leave->guards->phone_number, $notificationResponse['sms_message']);
                    }
                }
            }

            return redirect()->route('leave.index')->with('success', __('Leave successfully created.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show(Leave $leave)
    {
        //
    }

    /**
     * ออกใบลา (พิมพ์)
     */
    public function print($id)
    {
        if (!\Auth::user()->can('manage leave')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $id = decrypt($id);
        $leave = Leave::with('guards')->where('parent_id', parentId())->findOrFail($id);
        if ($this->leaveApplicantService->restrictsToOwnLeavesOnly(auth()->user())) {
            $this->leaveService->assertUserMayEditLeave(auth()->user(), $leave);
        }
        $guardInfo = $this->leaveApplicantService->resolveApplicantProfile(parentId(), $leave->guard_id);
        $leave->position = $guardInfo['position'] ?: $leave->position;
        $leave->employee_code = $guardInfo['employee_code'] ?: $leave->employee_code;
        $leave->department = $guardInfo['department'] ?: $leave->department;
        $leave->division = $guardInfo['division'] ?: $leave->division;
        return view('leave.print', compact('leave'));
    }


    public function edit($id)
    {
        if (\Auth::user()->can('edit leave')) {
            $id = decrypt($id);
            $leave = Leave::where('parent_id', parentId())->findOrFail($id);
            $this->leaveService->assertUserMayEditLeave(auth()->user(), $leave);
            $guardInfo = $this->leaveApplicantService->resolveApplicantProfile(parentId(), $leave->guard_id);
            $leave->position = $guardInfo['position'] ?: $leave->position;
            $leave->employee_code = $guardInfo['employee_code'] ?: $leave->employee_code;
            $leave->department = $guardInfo['department'] ?: $leave->department;
            $leave->division = $guardInfo['division'] ?: $leave->division;

            $user = auth()->user();
            $canSelectApplicant = $this->leaveApplicantService->canSelectOtherApplicants($user);
            $applicants = $canSelectApplicant
                ? $this->leaveService->applicantsForSelect(parentId())
                : [];

            return view('leave.edit', compact('leave', 'applicants', 'canSelectApplicant'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit leave')) {
            $pid = parentId();
            $authUser = auth()->user();
            $rules = $this->leaveService->storeValidationRules($request);
            if ($this->leaveApplicantService->canSelectOtherApplicants($authUser)) {
                $rules['guard_id'] = 'required|integer';
            }
            $validator = \Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }

            $id = decrypt($id);
            $leave = Leave::where('parent_id', $pid)->findOrFail($id);
            $this->leaveService->assertUserMayEditLeave($authUser, $leave);
            $oldStatus = $leave->status;

            $applicantId = $this->leaveService->resolveApplicantIdForStore($authUser, $request, $pid);
            $request->merge(['guard_id' => $applicantId]);

            $leave->status = ! empty($request->status) ? $request->status : 'Pending';
            if (! $authUser->can('leave approve')) {
                $leave->status = $oldStatus;
            }

            // TOR SYS-02: ห้ามอนุมัติใบลาของตนเอง
            if ($oldStatus !== $leave->status
                && in_array($leave->status, ['Approved', 'Approve'], true)
                && (int) $leave->guard_id === (int) $authUser->id) {
                return redirect()->back()->with('error', __('อนุมัติใบลาของตนเองไม่ได้'));
            }

            $this->leaveService->fillLeaveFromRequest($leave, $request);

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $fileName = 'leave_' . $leave->guard_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/leave', $fileName, 'public');
                $leave->attachment = $fileName;
            }

            $leave->save();

            // ส่ง Line Notification กลับ Guard เมื่อสถานะเปลี่ยน
            if ($oldStatus !== $leave->status) {
                try {
                    $guard = User::find($leave->guard_id);
                    if ($guard && !empty($guard->line_user_id)) {
                        $lineService = app(LineMessagingService::class);
                        $templateService = app(LineMessageTemplateService::class);
                        $message = $templateService->getLeaveStatusUpdateMessage($leave, $guard->name);
                        $lineService->pushForSecurityGuard($guard->line_user_id, $message);
                    }
                } catch (\Exception $e) {
                    Log::error('Line Leave Status Notification Error: ' . $e->getMessage());
                }
            }

            return redirect()->route('leave.index')->with('success', __('Leave successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('edit leave')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), LeaveSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $leave = Leave::where('parent_id', parentId())->findOrFail(decrypt($id));
        $this->leaveService->assertUserMayEditLeave(auth()->user(), $leave);

        try {
            $this->leaveSignatureImageService->syncInlineSignatures($leave, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $leave->refresh();
        if (!$this->leaveSignatureImageService->hasAnySignature($leave)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นอย่างน้อย 1 ช่อง'))->withInput();
        }
        $this->leaveSignatureImageService->discardSignedAttachmentFile($leave->fresh());

        return redirect()->route('leave.index')->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete leave')) {
            $id = decrypt($id);
            $leave = Leave::where('parent_id', parentId())->findOrFail($id);
            if ($this->leaveApplicantService->restrictsToOwnLeavesOnly(auth()->user())) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            try {
                $leave->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->route('leave.index')->with('success', __('Leave successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }
    public function todayleave(Request $request)
    {
        if (\Auth::user()->can('manage leave')) {
            return $this->renderLeaveIndex($request, true);
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    private function renderLeaveIndex(Request $request, bool $todayOnly)
    {
        $validated = $request->validate($this->leaveService->indexFilterRules());

        $query = $this->leaveService->listQueryForUser(auth()->user(), parentId());
        if ($todayOnly) {
            $today = \Carbon\Carbon::now()->toDateString();
            $query->where('start_date', '<=', $today)->where('end_date', '>=', $today);
        }
        $this->leaveService->applyIndexFilters($query, $validated);
        $this->leaveService->applyIndexSort($query, $validated);

        $leaves = $query->paginate(datatableListPerPage())->withQueryString();
        $this->injectLeaveHasReplacement($leaves);

        $filterOptions = $this->leaveService->indexFilterOptions(parentId(), auth()->user());

        return view('leave.index', array_merge(
            compact('leaves', 'todayOnly'),
            $filterOptions
        ));
    }

    private function injectLeaveHasReplacement($leaves): void
    {
        $pid = parentId();
        $isClient = auth()->user()->type === 'client';
        $clientId = $isClient ? auth()->user()->id : null;

        foreach ($leaves as $leave) {
            if (! $this->leaveApplicantService->leaveRecordIsSecurityGuard($leave)) {
                $leave->has_replacement = false;

                continue;
            }
            $query = DB::table('schedulings')
                ->where('parent_id', $pid)
                ->where('replaced_guard_id', $leave->guard_id)
                ->where('start_date', '<=', $leave->end_date)
                ->where('end_date', '>=', $leave->start_date)
                ->where('is_replacement', true);
            if ($clientId) {
                $query->where('client', $clientId);
            }
            $leave->has_replacement = $query->exists();
        }
    }

    /**
     * รปภ.ที่ว่างตลอดช่วงวันที่ลา สำหรับใช้แทน
     */
    public function getAvailableReplacementGuardsForLeave(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        if (!\Auth::user()->can('edit scheduling') || !\Auth::user()->can('manage leave')) {
            return response()->json(['error' => __('Permission Denied.')], 403);
        }

        $leaveId = (int) $request->input('leave_id');
        $pid = parentId();

        $leave = Leave::where('id', $leaveId)
            ->where('parent_id', $pid)
            ->first();

        if (!$leave) {
            return response()->json(['error' => __('Leave not found.')], 404);
        }

        if (! $this->leaveApplicantService->leaveRecordIsSecurityGuard($leave)) {
            return response()->json(['error' => __('Only security guard leaves support replacement.')], 422);
        }

        $repStart = $leave->start_date;
        $repEnd = $leave->end_date;

        $clientOnly = auth()->user()->type === 'client' ? (int) auth()->user()->id : null;
        $busyGuardIds = $availabilityService->getBusyGuardIdsForLeaveReplacement(
            $pid,
            $repStart,
            $repEnd,
            (int) $leave->guard_id,
            $clientOnly
        );

        $guards = User::where('parent_id', $pid)
            ->where('type', 'security guard')
            ->whereNotIn('id', $busyGuardIds)
            ->where('id', '!=', $leave->guard_id)
            ->orderBy('name')
            ->get(['id', 'name', 'phone_number']);

        $shiftsByGuard = $availabilityService->getShiftsInLeaveRangeForGuards(
            $pid,
            $repStart,
            $repEnd,
            $guards->pluck('id')->all()
        );
        $guardsPayload = $guards->map(function ($g) use ($shiftsByGuard) {
            return [
                'id' => $g->id,
                'name' => $g->name,
                'phone_number' => $g->phone_number,
                'shifts_in_leave_period' => $shiftsByGuard[$g->id] ?? [],
            ];
        })->values();

        return response()->json([
            'guards' => $guardsPayload,
            'start_date' => $repStart,
            'end_date' => $repEnd,
        ]);
    }

    /**
     * หาคนแทนสำหรับการลา - แทนทุก scheduling ที่ทับกับช่วงวันลาของรปภ.
     */
    public function replaceForLeave(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        if (!\Auth::user()->can('edit scheduling') || !\Auth::user()->can('manage leave')) {
            return response()->json(['error' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'leave_id' => 'required|integer',
            'new_guard_id' => 'required|integer',
        ]);

        $pid = parentId();
        $leave = Leave::where('id', $request->leave_id)->where('parent_id', $pid)->first();

        if (!$leave) {
            return response()->json(['error' => __('Leave not found.')], 404);
        }

        if (! $this->leaveApplicantService->leaveRecordIsSecurityGuard($leave)) {
            return response()->json(['error' => __('Only security guard leaves support replacement.')], 422);
        }

        if (!in_array($leave->status, ['Approved', 'Approve'])) {
            return response()->json(['error' => __('Only approved leaves can be replaced.')], 422);
        }

        $today = \Carbon\Carbon::now()->toDateString();
        if ($leave->end_date < $today) {
            return response()->json(['error' => __('Leave period has already ended.')], 422);
        }

        $newGuard = User::where('id', $request->new_guard_id)
            ->where('parent_id', $pid)
            ->where('type', 'security guard')
            ->first();

        if (!$newGuard) {
            return response()->json(['error' => __('Guard not found.')], 404);
        }

        $repStart = $leave->start_date;
        $repEnd = $leave->end_date;

        $clientOnly = auth()->user()->type === 'client' ? (int) auth()->user()->id : null;
        if ($availabilityService->guardHasLeaveReplacementConflict(
            $pid,
            (int) $newGuard->id,
            (int) $leave->guard_id,
            $repStart,
            $repEnd,
            $clientOnly
        )) {
            return response()->json(['error' => __('Guard already has assignment in this date range.')], 422);
        }

        $schedulingsQuery = Scheduling::where('parent_id', $pid)
            ->where('guard_id', $leave->guard_id)
            ->where('start_date', '<=', $repEnd)
            ->where('end_date', '>=', $repStart);
        if (auth()->user()->type === 'client') {
            $schedulingsQuery->where('client', auth()->user()->id);
        }
        $schedulings = $schedulingsQuery->get();

        if ($schedulings->isEmpty()) {
            return response()->json(['error' => __('No scheduling found for this leave period.')], 422);
        }

        $replacedCount = 0;

        foreach ($schedulings as $scheduling) {
            $origStart = $scheduling->start_date;
            $origEnd = $scheduling->end_date;
            $sRepStart = max($origStart, $repStart);
            $sRepEnd = min($origEnd, $repEnd);

            if ($sRepStart > $sRepEnd) {
                continue;
            }

            try {
                $this->doReplaceScheduling($scheduling, $newGuard, $sRepStart, $sRepEnd, $pid);
                $replacedCount++;
            } catch (\Exception $e) {
                Log::error('Leave replace error: ' . $e->getMessage(), ['scheduling_id' => $scheduling->id]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => __('Replaced successfully.') . ' (' . $replacedCount . ' ' . __('items') . ')',
            'guard_name' => $newGuard->name,
        ]);
    }

    private function doReplaceScheduling(Scheduling $scheduling, User $newGuard, string $repStart, string $repEnd, int $pid): void
    {
        $origStart = $scheduling->start_date;
        $origEnd = $scheduling->end_date;
        $origGuardId = $scheduling->guard_id;

        if ($repStart === $origStart && $repEnd === $origEnd) {
            $scheduling->guard_id = $newGuard->id;
            $scheduling->is_replacement = true;
            $scheduling->replaced_guard_id = $origGuardId;
            $scheduling->replacement_assigned_at = \Carbon\Carbon::now(config('app.timezone') ?: 'Asia/Bangkok');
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
                'replacement_assigned_at' => \Carbon\Carbon::now(config('app.timezone') ?: 'Asia/Bangkok'),
            ]);
            $newScheduling->load(['guards', 'clients', 'locationes', 'dutys.workingTime']);
            $this->sendReplacementNotifications($newScheduling, $repStart);

            if ($repStart === $origStart) {
                $scheduling->start_date = \Carbon\Carbon::parse($repEnd)->addDay()->toDateString();
                $scheduling->save();
            } elseif ($repEnd === $origEnd) {
                $scheduling->end_date = \Carbon\Carbon::parse($repStart)->subDay()->toDateString();
                $scheduling->save();
            } else {
                $scheduling->end_date = \Carbon\Carbon::parse($repStart)->subDay()->toDateString();
                $scheduling->save();
                Scheduling::create([
                    'guard_id' => $origGuardId,
                    'start_date' => \Carbon\Carbon::parse($repEnd)->addDay()->toDateString(),
                    'end_date' => $origEnd,
                    'client' => $scheduling->client,
                    'location' => $scheduling->location,
                    'duty_time' => $scheduling->duty_time,
                    'notes' => $scheduling->notes,
                    'parent_id' => $pid,
                ]);
            }
        }
    }

    private function sendReplacementNotifications(Scheduling $scheduling, string $date): void
    {
        $guard = $scheduling->guards;
        if (!$guard || empty($guard->line_user_id)) {
            return;
        }
        $pid = $scheduling->parent_id;
        $dayName = \Carbon\Carbon::parse($date)->locale('en')->dayName;
        $duty = $scheduling->dutys;
        $fromTime = '-';
        $toTime = '-';
        if ($duty) {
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
            $dateFormatted = btDate(\Carbon\Carbon::parse($date, config('app.timezone') ?: 'Asia/Bangkok'), 'd/m/Y');
            $message = $templateService->getReplacementAssignmentMessage($scheduling, $fromTime, $toTime, $dateFormatted);
            $lineService->pushForSecurityGuard($guard->line_user_id, $message);
        } catch (\Exception $e) {
            Log::error('Leave replacement LINE error: ' . $e->getMessage());
        }
    }
}
