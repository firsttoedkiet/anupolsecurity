<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\LeaveApplicantService;
use App\Services\LeaveService;
use App\Services\LineManagementMulticastRecipientService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use App\Services\ReplacementGuardAvailabilityService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LeaveController extends Controller
{
    public function __construct(
        protected LineMessagingService $lineMessagingService,
        protected LineMessageTemplateService $lineMessageTemplateService,
        protected LineManagementMulticastRecipientService $lineManagementMulticastRecipientService,
        protected LeaveApplicantService $leaveApplicantService,
        protected LeaveService $leaveService,
    ) {}

    /**
     * รายการใบลาทั้งหมด (สำหรับ owner/admin)
     */
    public function index(Request $request)
    {
        $parentId = parentId();

        $query = Leave::where('parent_id', $parentId)
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('date_from')) {
            $query->where('end_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('start_date', '<=', $request->date_to);
        }

        $perPage = min((int) $request->input('per_page', 4), 50);
        $paginated = $query->paginate($perPage);
        $leaves = $paginated->items();

        $leaveTypeMap = [
            'personal'          => 'ลากิจ',
            'emergency_personal' => 'ลากิจฉุกเฉิน',
            'sick'              => 'ลาป่วย',
        ];

        $pid = parentId();
        $data = collect($leaves)->map(function ($item) use ($pid) {
            $base = $this->formatLeaveResponse($item);
            $guard = User::find($item->guard_id);
            $hasReplacement = false;
            if ($this->leaveApplicantService->leaveRecordIsSecurityGuard($item)) {
                $hasReplacement = DB::table('schedulings')
                    ->where('parent_id', $pid)
                    ->where('replaced_guard_id', $item->guard_id)
                    ->where('start_date', '<=', $item->end_date)
                    ->where('end_date', '>=', $item->start_date)
                    ->where('is_replacement', true)
                    ->exists();
            }
            return array_merge($base, [
                'guard_id'       => $item->guard_id,
                'guard_name'     => $guard->name ?? '-',
                'guard_phone'    => $guard->phone_number ?? null,
                'applicant_type' => $guard->type ?? null,
                'applicant_is_security_guard' => $this->leaveApplicantService->isSecurityGuardType($guard->type ?? null),
                'has_replacement' => $hasReplacement,
                'created_at'     => $item->created_at?->toISOString(),
            ]);
        })->values()->all();

        return response()->json([
            'status'   => 'success',
            'data'     => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages'  => $paginated->lastPage(),
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * อนุมัติใบลา (owner/super admin)
     */
    public function approve(Request $request, $id)
    {
        $user = $request->user();

        if (!in_array($user->type, ['super admin', 'owner'])) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied.'], 403);
        }

        $parentId = parentId();
        $leave = Leave::where('parent_id', $parentId)->findOrFail($id);

        // TOR SYS-02: ห้ามอนุมัติใบลาของตนเอง
        if ((int) $leave->guard_id === (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'อนุมัติใบลาของตนเองไม่ได้'], 403);
        }

        $leave->status = 'Approved';
        $leave->save();

        // ส่ง Line Notification กลับ Guard
        try {
            $guard = User::find($leave->guard_id);
            if ($guard && !empty($guard->line_user_id)) {
                $message = $this->lineMessageTemplateService->getLeaveStatusUpdateMessage($leave, $guard->name);
                $this->lineMessagingService->pushForSecurityGuard($guard->line_user_id, $message);
            }
        } catch (\Exception $e) {
            Log::error('Line Leave Approve Notification Error: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'อนุมัติใบลาเรียบร้อยแล้ว',
        ]);
    }

    /**
     * ปฏิเสธใบลา (owner/super admin)
     */
    public function reject(Request $request, $id)
    {
        $user = $request->user();

        if (!in_array($user->type, ['super admin', 'owner'])) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied.'], 403);
        }

        $parentId = parentId();
        $leave = Leave::where('parent_id', $parentId)->findOrFail($id);

        // TOR SYS-02: ห้ามอนุมัติใบลาของตนเอง
        if ((int) $leave->guard_id === (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'อนุมัติใบลาของตนเองไม่ได้'], 403);
        }

        $leave->status = 'Reject';
        $leave->save();

        // ส่ง Line Notification กลับ Guard
        try {
            $guard = User::find($leave->guard_id);
            if ($guard && !empty($guard->line_user_id)) {
                $message = $this->lineMessageTemplateService->getLeaveStatusUpdateMessage($leave, $guard->name);
                $this->lineMessagingService->pushForSecurityGuard($guard->line_user_id, $message);
            }
        } catch (\Exception $e) {
            Log::error('Line Leave Reject Notification Error: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'ปฏิเสธใบลาเรียบร้อยแล้ว',
        ]);
    }

    /**
     * Super Admin: รายการใบลาทั้งหมดไม่กรอง parent_id
     */
    public function superAdminIndex(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $query = Leave::orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 4), 50);
        $paginated = $query->paginate($perPage);
        $leaves = $paginated->items();

        $leaveTypeMap = [
            'personal'          => 'ลากิจ',
            'emergency_personal' => 'ลากิจฉุกเฉิน',
            'sick'              => 'ลาป่วย',
        ];

        $data = collect($leaves)->map(function ($item) use ($leaveTypeMap) {
            $start = Carbon::parse($item->start_date);
            $end   = Carbon::parse($item->end_date);
            $days  = $start->diffInDays($end) + 1;
            $guard = User::find($item->guard_id);

            return [
                'id'         => $item->id,
                'guard_id'   => $item->guard_id,
                'guard_name' => $guard->name ?? '-',
                'leave_type' => $item->leave_type,
                'type_label' => $leaveTypeMap[$item->leave_type] ?? $item->leave_type,
                'start_date' => $start->format('Y-m-d'),
                'end_date'   => $end->format('Y-m-d'),
                'duration'   => $days,
                'reason'     => $item->reason,
                'status'     => $item->status,
                'attachment' => $item->attachment
                    ? asset('storage/upload/leave/' . $item->attachment)
                    : null,
                'parent_id'  => $item->parent_id,
                'created_at' => $item->created_at?->toISOString(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * Super Admin: อนุมัติใบลา ไม่กรอง parent_id
     */
    public function superAdminApprove(Request $request, $id)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $leave = Leave::findOrFail($id);

        // TOR SYS-02: ห้ามอนุมัติใบลาของตนเอง
        if ((int) $leave->guard_id === (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'อนุมัติใบลาของตนเองไม่ได้'], 403);
        }

        $leave->status = 'Approved';
        $leave->save();

        try {
            $guard = User::find($leave->guard_id);
            if ($guard && !empty($guard->line_user_id)) {
                $message = $this->lineMessageTemplateService->getLeaveStatusUpdateMessage($leave, $guard->name);
                $this->lineMessagingService->pushForSecurityGuard($guard->line_user_id, $message);
            }
        } catch (\Exception $e) {
            Log::error('Line Leave Approve Notification Error: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'อนุมัติใบลาเรียบร้อยแล้ว',
        ]);
    }

    /**
     * Super Admin: ปฏิเสธใบลา ไม่กรอง parent_id
     */
    public function superAdminReject(Request $request, $id)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $leave = Leave::findOrFail($id);

        // TOR SYS-02: ห้ามอนุมัติใบลาของตนเอง
        if ((int) $leave->guard_id === (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'อนุมัติใบลาของตนเองไม่ได้'], 403);
        }

        $leave->status = 'Reject';
        $leave->save();

        try {
            $guard = User::find($leave->guard_id);
            if ($guard && !empty($guard->line_user_id)) {
                $message = $this->lineMessageTemplateService->getLeaveStatusUpdateMessage($leave, $guard->name);
                $this->lineMessagingService->pushForSecurityGuard($guard->line_user_id, $message);
            }
        } catch (\Exception $e) {
            Log::error('Line Leave Reject Notification Error: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'ปฏิเสธใบลาเรียบร้อยแล้ว',
        ]);
    }

    /**
     * ส่งคำขอลา (สำหรับ security guard)
     * รองรับ: leave_unit (day|hour), hourly fields, return_to_work_date, contact_during_leave
     */
    public function submit(Request $request)
    {
        $user = $request->user();

        if (! $this->leaveApplicantService->isEligibleApplicant($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.',
            ], 403);
        }

        $leaveUnit = $request->input('leave_unit', 'day');

        $validator = \Validator::make(
            $request->all(),
            $this->leaveService->mobileSubmitValidationRules($user, $leaveUnit)
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $leave = new Leave();
        $leave->guard_id   = $user->id;
        $leave->leave_type = $request->input('leave_type');
        $leave->leave_unit = $leaveUnit;
        $leave->reason     = $request->input('reason');
        $leave->status     = 'Pending';
        $leave->parent_id  = $user->parent_id;
        $leave->position   = $request->input('position');
        $leave->employee_code = $request->input('employee_code');
        $leave->department = $request->input('department');
        $leave->division   = $request->input('division');
        $leave->contact_during_leave = $request->input('contact_during_leave');

        if ($leaveUnit === 'hour') {
            $leave->start_date = $leave->end_date = $request->input('hourly_leave_date');
            $leave->hourly_leave_date = $request->input('hourly_leave_date');
            $leave->hourly_from_time = $request->input('hourly_from_time');
            $leave->hourly_to_time   = $request->input('hourly_to_time');
            $leave->hourly_hours     = $request->input('hourly_hours');
            $leave->total_days       = 0;
        } else {
            $leave->start_date = $request->input('start_date');
            $leave->end_date   = $request->input('end_date');
            $leave->return_to_work_date = $request->input('return_to_work_date');
            $leave->total_days = Carbon::parse($leave->start_date)->diffInDays(Carbon::parse($leave->end_date)) + 1;
        }

        if ($request->hasFile('attachment')) {
            $file     = $request->file('attachment');
            $fileName = 'leave_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/leave', $fileName, 'public');
            $leave->attachment = $fileName;
        }

        $leave->save();

        $this->leaveService->syncApplicantSignatureFromMobile($leave, $request);
        $leave->refresh();

        try {
            $parentId = $user->parent_id;
            $lineUserIds = $this->lineManagementMulticastRecipientService->mainOaMulticastLineUserIds(
                $parentId,
                LineManagementMulticastRecipientService::MAIN_OA_CONTEXT_LEAVE_REQUEST
            );
            if (! empty($lineUserIds)) {
                $message = $this->lineMessageTemplateService->getLeaveRequestMessage($leave, $user->name);
                $this->lineMessagingService->multicast($lineUserIds, $message);
            }
        } catch (\Exception $e) {
            Log::error('Line Leave Notification Error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'ส่งคำขอลาเรียบร้อยแล้ว',
            'data'    => $this->formatLeaveResponse($leave),
        ], 200);
    }

    /**
     * ดึงข้อมูลเจ้าหน้าที่สำหรับ pre-fill ฟอร์มใบลา (security guard เท่านั้น)
     */
    public function myGuardDetails(Request $request)
    {
        $user = $request->user();
        if (! $this->leaveApplicantService->isEligibleApplicant($user)) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }
        $pid = (int) ($user->parent_id ?? $user->id);
        $data = $this->leaveApplicantService->resolveApplicantProfile($pid, $user->id);

        return response()->json(['success' => true, 'data' => $data]);
    }

    private function formatLeaveResponse(Leave $item): array
    {
        $leaveTypeMap = [
            'personal' => 'ลากิจ',
            'emergency_personal' => 'ลากิจฉุกเฉิน',
            'sick' => 'ลาป่วย',
        ];
        $start = Carbon::parse($item->start_date);
        $end   = Carbon::parse($item->end_date);
        $days  = ($item->leave_unit ?? 'day') === 'hour' ? 0 : ($start->diffInDays($end) + 1);

        $data = [
            'id'               => $item->id,
            'leave_type'       => $item->leave_type,
            'type_label'       => $leaveTypeMap[$item->leave_type] ?? $item->leave_type,
            'leave_unit'       => $item->leave_unit ?? 'day',
            'start_date'       => $start->format('Y-m-d'),
            'end_date'         => $end->format('Y-m-d'),
            'duration'         => $days,
            'reason'           => $item->reason,
            'status'           => $item->status,
            'attachment'       => $item->attachment ? asset('storage/upload/leave/' . $item->attachment) : null,
            'position'         => $item->position,
            'employee_code'    => $item->employee_code,
            'department'       => $item->department,
            'division'         => $item->division,
            'return_to_work_date' => $item->return_to_work_date?->format('Y-m-d'),
            'contact_during_leave' => $item->contact_during_leave,
        ];
        if (($item->leave_unit ?? 'day') === 'hour') {
            $data['hourly_leave_date'] = $item->hourly_leave_date?->format('Y-m-d');
            $data['hourly_from_time']  = $item->hourly_from_time ? substr($item->hourly_from_time, 0, 5) : null;
            $data['hourly_to_time']    = $item->hourly_to_time ? substr($item->hourly_to_time, 0, 5) : null;
            $data['hourly_hours']      = $item->hourly_hours ? (float) $item->hourly_hours : null;
        }
        return $data;
    }

    /**
     * ประวัติการลา
     */
    public function history(Request $request)
    {
        $user = $request->user();

        if (! $this->leaveApplicantService->isEligibleApplicant($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.',
            ], 403);
        }

        $perPage = (int) $request->input('per_page', 10);
        $search  = $request->input('search', '');

        $query = Leave::where('guard_id', $user->id)
            ->orderBy('created_at', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                  ->orWhere('leave_type', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%");
            });
        }

        $paginated = $query->paginate($perPage);

        $leaveTypeMap = [
            'personal'          => 'ลากิจ',
            'emergency_personal' => 'ลากิจฉุกเฉิน',
            'sick'              => 'ลาป่วย',
        ];

        $data = collect($paginated->items())->map(function ($item) {
            $base = $this->formatLeaveResponse($item);
            $start = Carbon::parse($item->start_date);
            $end   = Carbon::parse($item->end_date);
            $days  = ($item->leave_unit ?? 'day') === 'hour' ? 0 : ($start->diffInDays($end) + 1);
            return array_merge($base, [
                'leave_id'   => $item->id,
                'type'       => $base['type_label'],
                'start_date' => $start->format('d/m/Y'),
                'end_date'   => $end->format('d/m/Y'),
                'duration'   => ($item->leave_unit ?? 'day') === 'hour'
                    ? ($item->hourly_hours ? round((float) $item->hourly_hours, 1) . ' ชม.' : '-')
                    : ($days . ' วัน'),
                'created_at' => $item->created_at->format('d/m/Y H:i'),
            ]);
        });

        return response()->json([
            'success'    => true,
            'data'       => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages'  => $paginated->lastPage(),
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
            ],
        ], 200);
    }

    /**
     * รายชื่อรปภ.ที่ว่างช่วงวันที่ลา (สำหรับหาคนแทน)
     */
    public function availableReplacementGuards(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }
        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $leaveId = (int) $request->input('leave_id');

        $leave = Leave::where('id', $leaveId)->where('parent_id', $pid)->first();

        if (!$leave) {
            return response()->json(['success' => false, 'message' => 'ไม่พบใบลา'], 404);
        }

        if (! $this->leaveApplicantService->leaveRecordIsSecurityGuard($leave)) {
            return response()->json(['success' => false, 'message' => 'เฉพาะใบลารปภ.เท่านั้นที่หาคนแทนได้'], 422);
        }

        $repStart = $leave->start_date;
        $repEnd = $leave->end_date;

        $busyGuardIds = $availabilityService->getBusyGuardIdsForLeaveReplacement(
            $pid,
            $repStart,
            $repEnd,
            (int) $leave->guard_id,
            null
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

        return response()->json([
            'success' => true,
            'data' => $guards->map(function ($g) use ($shiftsByGuard) {
                return [
                    'id' => $g->id,
                    'name' => $g->name,
                    'phone_number' => $g->phone_number,
                    'shifts_in_leave_period' => $shiftsByGuard[$g->id] ?? [],
                ];
            })->values(),
        ]);
    }

    /**
     * หาคนแทนสำหรับการลา
     */
    public function replaceForLeave(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }
        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        $request->validate([
            'leave_id'     => 'required|integer',
            'new_guard_id' => 'required|integer',
        ]);

        $leave = Leave::where('id', $request->leave_id)->where('parent_id', $pid)->first();

        if (!$leave) {
            return response()->json(['success' => false, 'message' => 'ไม่พบใบลา'], 404);
        }

        if (! $this->leaveApplicantService->leaveRecordIsSecurityGuard($leave)) {
            return response()->json(['success' => false, 'message' => 'เฉพาะใบลารปภ.เท่านั้นที่หาคนแทนได้'], 422);
        }

        if (!in_array($leave->status, ['Approved', 'Approve'])) {
            return response()->json(['success' => false, 'message' => 'เฉพาะใบลาที่อนุมัติแล้วเท่านั้นที่สามารถหาคนแทนได้'], 422);
        }

        $today = Carbon::now()->toDateString();
        if ($leave->end_date < $today) {
            return response()->json(['success' => false, 'message' => 'ช่วงการลาหมดเวลาแล้ว'], 422);
        }

        $newGuard = User::where('id', $request->new_guard_id)
            ->where('parent_id', $pid)
            ->where('type', 'security guard')
            ->first();

        if (!$newGuard) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรปภ.'], 404);
        }

        $repStart = $leave->start_date;
        $repEnd = $leave->end_date;

        if ($availabilityService->guardHasLeaveReplacementConflict(
            $pid,
            (int) $newGuard->id,
            (int) $leave->guard_id,
            $repStart,
            $repEnd,
            null
        )) {
            return response()->json(['success' => false, 'message' => 'รปภ.มีงานในช่วงวันที่นี้แล้ว'], 422);
        }

        $schedulings = Scheduling::where('parent_id', $pid)
            ->where('guard_id', $leave->guard_id)
            ->where('start_date', '<=', $repEnd)
            ->where('end_date', '>=', $repStart)
            ->get();

        if ($schedulings->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'ไม่พบตารางงานในช่วงการลา'], 422);
        }

        $replacedCount = 0;
        $origGuardId = $leave->guard_id;

        foreach ($schedulings as $scheduling) {
            $origStart = $scheduling->start_date;
            $origEnd = $scheduling->end_date;
            $sRepStart = max($origStart, $repStart);
            $sRepEnd = min($origEnd, $repEnd);

            if ($sRepStart > $sRepEnd) {
                continue;
            }

            try {
                if ($sRepStart === $origStart && $sRepEnd === $origEnd) {
                    $scheduling->guard_id = $newGuard->id;
                    $scheduling->is_replacement = true;
                    $scheduling->replaced_guard_id = $origGuardId;
                    $scheduling->replacement_assigned_at = Carbon::now(config('app.timezone'));
                    $scheduling->save();
                } else {
                    $newScheduling = Scheduling::create([
                        'guard_id'              => $newGuard->id,
                        'start_date'            => $sRepStart,
                        'end_date'              => $sRepEnd,
                        'client'                => $scheduling->client,
                        'location'              => $scheduling->location,
                        'duty_time'             => $scheduling->duty_time,
                        'notes'                 => $scheduling->notes,
                        'parent_id'             => $pid,
                        'is_replacement'        => true,
                        'replaced_guard_id'     => $origGuardId,
                        'replacement_assigned_at' => Carbon::now(config('app.timezone')),
                    ]);

                    if ($sRepStart === $origStart) {
                        $scheduling->start_date = Carbon::parse($sRepEnd)->addDay()->toDateString();
                        $scheduling->save();
                    } elseif ($sRepEnd === $origEnd) {
                        $scheduling->end_date = Carbon::parse($sRepStart)->subDay()->toDateString();
                        $scheduling->save();
                    } else {
                        $scheduling->end_date = Carbon::parse($sRepStart)->subDay()->toDateString();
                        $scheduling->save();
                        Scheduling::create([
                            'guard_id'  => $origGuardId,
                            'start_date' => Carbon::parse($sRepEnd)->addDay()->toDateString(),
                            'end_date'   => $origEnd,
                            'client'     => $scheduling->client,
                            'location'   => $scheduling->location,
                            'duty_time'  => $scheduling->duty_time,
                            'notes'      => $scheduling->notes,
                            'parent_id'  => $pid,
                        ]);
                    }
                }
                $replacedCount++;
            } catch (\Exception $e) {
                Log::error('Leave replace error: ' . $e->getMessage(), ['scheduling_id' => $scheduling->id]);
            }
        }

        return response()->json([
            'success'     => true,
            'message'     => 'มอบหมายคนแทนสำเร็จ (' . $replacedCount . ' รายการ)',
            'guard_name'   => $newGuard->name,
        ]);
    }
}
