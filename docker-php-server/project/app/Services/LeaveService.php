<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\User;
use App\Support\LeaveTypeCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LeaveService
{
    public function __construct(
        protected LeaveApplicantService $leaveApplicantService
    ) {
    }

    public function listQueryForUser(User $user, int $parentId): Builder
    {
        $query = Leave::query()
            ->with('guards')
            ->where('parent_id', $parentId)
            ->orderByDesc('id');

        if ($this->leaveApplicantService->restrictsToOwnLeavesOnly($user)) {
            $query->where('guard_id', $user->id);
        }

        return $query;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function indexFilterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'user_type' => ['nullable', 'string', 'max:50'],
            'leave_type' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
            'department' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'sort' => ['nullable', 'string', 'max:50'],
            'dir' => ['nullable', 'in:asc,desc'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    /**
     * TOR SYS-06: เรียงลำดับ server-side ตาม whitelist (tumble override จาก listQueryForUser)
     *
     * @param  array<string, mixed>  $validated
     */
    public function applyIndexSort(Builder $query, array $validated): Builder
    {
        $sortable = ['department', 'leave_type', 'start_date', 'end_date', 'status', 'document_number', 'created_at', 'id'];
        $sort = (string) ($validated['sort'] ?? '');
        $dir = strtolower((string) ($validated['dir'] ?? '')) === 'asc' ? 'asc' : 'desc';

        if (in_array($sort, $sortable, true)) {
            return $query->reorder($sort, $dir);
        }

        return $query;
    }

        public function applyIndexFilters(Builder $query, array $validated): Builder
    {
        $q = trim((string) ($validated['q'] ?? ''));
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function (Builder $w) use ($like) {
                $w->where('department', 'like', $like)
                    ->orWhere('reason', 'like', $like)
                    ->orWhere('employee_code', 'like', $like)
                    ->orWhereHas('guards', function (Builder $guardQuery) use ($like) {
                        $guardQuery->where('name', 'like', $like);
                    });
            });
        }

        if (! empty($validated['user_type'])) {
            $userType = (string) $validated['user_type'];
            $query->whereHas('guards', function (Builder $guardQuery) use ($userType) {
                if ($userType === 'security guard') {
                    $guardQuery->whereIn('type', ['security guard', 'security_guard']);
                } else {
                    $guardQuery->where('type', $userType);
                }
            });
        }

        if (! empty($validated['leave_type'])) {
            $query->where('leave_type', $validated['leave_type']);
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $department = trim((string) ($validated['department'] ?? ''));
        if ($department !== '') {
            $query->where('department', $department);
        }

        if (! empty($validated['date_from'])) {
            $query->where('end_date', '>=', $validated['date_from']);
        }

        if (! empty($validated['date_to'])) {
            $query->where('start_date', '<=', $validated['date_to']);
        }

        return $query;
    }

    /**
     * @return array{employeeTypeOptions: array<string, string>, departmentOptions: array<string, string>, leaveTypeOptions: array<string, string>, statusOptions: array<string, string>}
     */
    public function indexFilterOptions(int $parentId, User $user): array
    {
        return [
            'employeeTypeOptions' => $this->employeeTypeOptions($parentId),
            'departmentOptions' => $this->departmentSelectOptions($parentId, request('department')),
            'leaveTypeOptions' => $this->leaveTypeOptions(),
            'statusOptions' => leaveStatus(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function employeeTypeOptions(int $parentId): array
    {
        $options = ['' => __('All')];
        $seen = ['' => true, 'security guard' => true];
        $options['security guard'] = $this->formatEmployeeTypeLabel('security guard');

        $types = $this->leaveApplicantService
            ->eligibleApplicantsQuery($parentId)
            ->whereNotNull('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        foreach ($types as $type) {
            $key = in_array($type, ['security guard', 'security_guard'], true) ? 'security guard' : (string) $type;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $options[$key] = $this->formatEmployeeTypeLabel($key);
        }

        return $options;
    }

    public function formatEmployeeTypeLabel(?string $type): string
    {
        $type = trim((string) $type);
        if ($type === '') {
            return '-';
        }

        return match ($type) {
            'security guard', 'security_guard' => __('Security Guard'),
            default => __($type) !== $type ? __($type) : ucwords(str_replace('_', ' ', $type)),
        };
    }

    /**
     * @return array<string, string>
     */
    public function departmentSelectOptions(int $parentId, ?string $selectedDepartment = null): array
    {
        $fromLeaves = Leave::query()
            ->where('parent_id', $parentId)
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department', 'department');

        $fromClients = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->orderBy('name')
            ->pluck('name', 'name');

        $merged = $fromClients->merge($fromLeaves)->unique()->sortKeys();
        $options = ['' => __('เลือกหน่วยงาน')] + $merged->all();

        $current = $selectedDepartment !== null ? trim($selectedDepartment) : '';
        if ($current !== '' && ! array_key_exists($current, $options)) {
            $options = [$current => $current] + $options;
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public function leaveTypeOptions(): array
    {
        return LeaveTypeCatalog::options();
    }

    public function formatLeaveTypeLabel(?string $leaveType): string
    {
        return LeaveTypeCatalog::label($leaveType);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<int, string|null>>
     */
    public function buildExportRows(int $parentId, User $user, array $filters, bool $todayOnly = false): array
    {
        $query = $this->listQueryForUser($user, $parentId);
        if ($todayOnly) {
            $today = \Carbon\Carbon::now()->toDateString();
            $query->where('start_date', '<=', $today)->where('end_date', '>=', $today);
        }
        $this->applyIndexFilters($query, $filters);

        $rows = [];
        foreach ($query->get() as $leave) {
            $duration = '-';
            if (($leave->leave_unit ?? 'day') === 'hour') {
                $duration = $leave->hourly_hours
                    ? number_format((float) $leave->hourly_hours, 1).' '.__('ชม.')
                    : __('ชม.');
            } elseif (! empty($leave->total_days)) {
                $duration = $leave->total_days.' '.__('วัน');
            }

            $rows[] = [
                $leave->guards->name ?? '-',
                $this->formatEmployeeTypeLabel($leave->guards->type ?? ''),
                $leave->department ?? '-',
                $this->formatLeaveTypeLabel($leave->leave_type),
                $leave->start_date ? dateFormat($leave->start_date) : '-',
                $leave->end_date ? dateFormat($leave->end_date) : '-',
                $duration,
                $leave->reason ?? '-',
                __($leave->status ?? '-'),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    public function applicantsForSelect(int $parentId): array
    {
        return $this->leaveApplicantService
            ->eligibleApplicantsQuery($parentId)
            ->pluck('name', 'id')
            ->prepend(__('Select employee'), '')
            ->all();
    }

    public function resolveApplicantIdForStore(User $authUser, Request $request, int $parentId): int
    {
        if ($this->leaveApplicantService->canSelectOtherApplicants($authUser)) {
            $applicantId = (int) $request->input('guard_id');
            $this->leaveApplicantService->findEligibleApplicantOrFail($parentId, $applicantId);

            return $applicantId;
        }

        if (! $this->leaveApplicantService->isEligibleApplicant($authUser)) {
            abort(403, __('Permission Denied.'));
        }

        return (int) $authUser->id;
    }

    public function assertUserMayEditLeave(User $user, Leave $leave): void
    {
        if ($this->leaveApplicantService->restrictsToOwnLeavesOnly($user) && (int) $leave->guard_id !== (int) $user->id) {
            abort(403, __('Permission Denied.'));
        }
    }

    public function fillLeaveFromRequest(Leave $leave, Request $request): void
    {
        $leave->guard_id = $request->guard_id;
        $leave->position = $request->position;
        $leave->employee_code = $request->employee_code;
        $leave->department = $request->department;
        $leave->division = $request->division;
        $leave->leave_type = $request->leave_type;
        $leave->contact_during_leave = $request->contact_during_leave;
        $leave->leave_unit = $request->input('leave_unit', 'day');
        $leave->reason = $request->reason;

        if ($leave->leave_unit === 'hour') {
            $leave->start_date = $leave->end_date = $request->hourly_leave_date;
            $leave->hourly_leave_date = $request->hourly_leave_date;
            $leave->hourly_from_time = $request->hourly_from_time;
            $leave->hourly_to_time = $request->hourly_to_time;
            $leave->hourly_hours = round(\Carbon\Carbon::parse($request->hourly_from_time)
                ->diffInMinutes(\Carbon\Carbon::parse($request->hourly_to_time)) / 60, 2);
            $leave->total_days = 0;
            $leave->return_to_work_date = null;
        } else {
            $leave->start_date = $request->start_date;
            $leave->end_date = $request->end_date;
            $leave->total_days = $leave->leave_unit === 'half_day' ? 0.5 : \Carbon\Carbon::parse($request->start_date)->diffInDays(\Carbon\Carbon::parse($request->end_date)) + 1;
            $leave->return_to_work_date = $request->return_to_work_date;
            $leave->hourly_leave_date = $leave->hourly_from_time = $leave->hourly_to_time = $leave->hourly_hours = null;
        }
    }

    /** กติกาไฟล์แนบใบลา ใช้ร่วมกันทั้งเว็บและแอปมือถือ */
    public static function attachmentRule(): string
    {
        return 'nullable|file|mimes:jpg,jpeg,png,pdf|max:' . fileMaxKb('document');
    }

    /**
     * @return array<string, mixed>
     */
    public function storeValidationRules(Request $request, ?string $currentLeaveType = null): array
    {
        $rules = [
            'reason' => 'required|string|max:1000',
            // TOR SYS-17: in ตาม catalog ของ tenant (เดิม web ไม่ validate field นี้เลย)
            'leave_type' => 'required|in:' . implode(',', array_keys(LeaveTypeCatalog::withCurrent($currentLeaveType))),
            'leave_unit' => 'sometimes|in:day,half_day,hour',
            'attachment' => self::attachmentRule(),
        ];

        $leaveUnit = $request->input('leave_unit', 'day');
        if ($leaveUnit === 'hour') {
            $rules['hourly_leave_date'] = 'required|date';
            $rules['hourly_from_time'] = 'required|date_format:H:i';
            $rules['hourly_to_time'] = 'required|date_format:H:i|after:hourly_from_time';
        } else {
            $rules['start_date'] = 'required|date';
            $rules['end_date'] = $leaveUnit === 'half_day' ? 'required|date|same:start_date' : 'required|date|after_or_equal:start_date';
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public function mobileSubmitValidationRules(User $user, string $leaveUnit): array
    {
        $rules = [
            'leave_type' => 'required|in:' . implode(',', LeaveTypeCatalog::values()),
            'leave_unit' => 'sometimes|in:day,half_day,hour',
            'reason' => 'required|string|max:1000',
            'attachment' => self::attachmentRule(),
        ];

        if ($leaveUnit === 'hour') {
            $rules['hourly_leave_date'] = 'required|date';
            $rules['hourly_from_time'] = 'required|date_format:H:i';
            $rules['hourly_to_time'] = 'required|date_format:H:i|after:hourly_from_time';
        } else {
            $rules['start_date'] = 'required|date';
            $rules['end_date'] = $leaveUnit === 'half_day' ? 'required|date|same:start_date' : 'required|date|after_or_equal:start_date';
        }

        $rules['signature_applicant'] = 'required|string|max:750000';

        return $rules;
    }

    public function syncApplicantSignatureFromMobile(Leave $leave, Request $request): void
    {
        $sigRequest = Request::create('/', 'POST', [
            'signature_applicant' => $request->input('signature_applicant'),
        ]);
        app(LeaveSignatureImageService::class)->syncInlineSignatures($leave, $sigRequest);
    }
}
