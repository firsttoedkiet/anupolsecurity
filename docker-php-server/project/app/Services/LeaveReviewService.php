<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveReviewService
{
    public const GUARD_TYPES = ['security guard', 'security_guard', 'guard'];

    public const GROUP_STAGES = [
        'guard' => ['หัวหน้าชุด / สายตรวจ', 'OP', 'HR'],
        'office' => ['หัวหน้าแผนก', 'HR', 'ผู้บริหาร'],
    ];

    public function stages(User $employee): array
    {
        return self::GROUP_STAGES[in_array($employee->type, self::GUARD_TYPES, true) ? 'guard' : 'office'];
    }

    public function eligibleReviewer(User $user): bool
    {
        return $user->can('leave approve') || in_array(strtolower(trim($user->type)), [
            'team leader','หัวหน้าชุด','patrol','operations','hr','hr manager','manager','ceo',
        ], true);
    }

    public function assign(User $employee, array $ids, int $tenant): void
    {
        $employee->leave_reviewers = json_encode($this->chainFor($this->stages($employee), $ids, $tenant, (int) $employee->id));
        $employee->save();
    }

    /**
     * ตั้งสายเดียวกันให้หลายคน คนที่เป็นผู้อนุมัติในสายนั้นเองจะถูกข้าม ให้ไปตั้งรายคน
     *
     * @param \Illuminate\Database\Eloquent\Builder<User> $employees
     * @return array{updated: int, skipped: int}
     */
    public function assignMany(\Illuminate\Database\Eloquent\Builder $employees, string $group, array $ids, int $tenant): array
    {
        $chain = $this->chainFor(self::GROUP_STAGES[$group], $ids, $tenant);
        $skipped = (clone $employees)->whereIn('id', array_values($chain))->count();
        $updated = $employees->whereNotIn('id', array_values($chain))->update(['leave_reviewers' => json_encode($chain)]);

        return compact('updated', 'skipped');
    }

    /** @return array<string, int> ขั้นอนุมัติ => id ผู้อนุมัติ */
    private function chainFor(array $stages, array $ids, int $tenant, ?int $applicantId = null): array
    {
        $ids = array_values(array_map('intval', $ids));
        $reviewers = User::whereIn('id', $ids)->where('is_active', 1)
            ->where(fn ($q) => $q->where('parent_id', $tenant)->orWhere('id', $tenant))->get();
        if ($reviewers->count() !== 3 || in_array($applicantId, $ids, true)
            || $reviewers->contains(fn ($u) => !$this->eligibleReviewer($u))) {
            throw ValidationException::withMessages(['reviewers' => 'เลือกผู้อนุมัติที่มีสิทธิ์ 3 คน ไม่ซ้ำกันและไม่ใช่ผู้ลา']);
        }
        $reviewers = $reviewers->keyBy('id');
        foreach ($stages as $i => $stage) {
            if (!$this->matchesStage($reviewers[$ids[$i]], $stage)) {
                throw ValidationException::withMessages(['reviewers' => 'บทบาทผู้อนุมัติไม่ตรงกับขั้น '.$stage]);
            }
        }

        return array_combine($stages, $ids);
    }

    public function matchesStage(User $user, string $stage): bool
    {
        $types = match ($stage) {
            'หัวหน้าชุด / สายตรวจ' => ['team leader','team_leader','หัวหน้าชุด','patrol','สายตรวจ'],
            'OP' => ['operations','op','ฝ่ายปฏิบัติการ'],
            'HR' => ['hr','hr manager','hr(golf)','hr(tip)','it(hr)','ฝ่ายบุคคล'],
            'หัวหน้าแผนก' => ['manager','department head','หัวหน้าแผนก','marketing manager','hr manager'],
            'ผู้บริหาร' => ['ceo','owner','ผู้บริหาร'],
            default => [],
        };
        return in_array(strtolower(trim($user->type)), $types, true) && $this->eligibleReviewer($user);
    }

    /**
     * ผลอนุมัติในระบบเรียงตามขั้น สำหรับพิมพ์ใบลา ขั้นที่ยังไม่ถึงมี approved เป็น null
     *
     * @return list<array{stage: string, name: string, approved: ?bool, at: ?\Illuminate\Support\Carbon}>
     */
    public function history(Leave $leave): array
    {
        $log = json_decode($leave->review_log ?? '[]', true) ?: [];
        if ($log === []) {
            return [];
        }
        $rows = array_map(fn ($step) => [
            'stage' => $step['stage'], 'actor' => $step['actor'], 'approved' => (bool) $step['approved'],
            'at' => \Illuminate\Support\Carbon::parse($step['at'])->timezone(config('app.timezone')),
        ], $log);
        if ($leave->status === 'Pending') {
            $chain = json_decode($leave->review_chain ?? '[]', true) ?: [];
            foreach (array_slice($chain, count($log), null, true) as $stage => $actor) {
                $rows[] = ['stage' => $stage, 'actor' => $actor, 'approved' => null, 'at' => null];
            }
        }
        $names = User::whereIn('id', array_column($rows, 'actor'))->pluck('name', 'id');

        return array_map(fn ($row) => [
            'stage' => $row['stage'], 'name' => $names[$row['actor']] ?? '-',
            'approved' => $row['approved'], 'at' => $row['at'],
        ], $rows);
    }

    public function decide(User $actor, int $id, bool $approve, ?string $reason): Leave
    {
        $reason = trim($reason ?? '');
        if (!$approve && ($reason === '' || mb_strlen($reason) > 1000)) {
            throw ValidationException::withMessages(['rejection_reason' => 'ระบุเหตุผลไม่อนุมัติ 1–1000 ตัวอักษร']);
        }
        $result = DB::transaction(function () use ($actor, $id, $approve, $reason) {
            $leave = Leave::where('parent_id', parentId())->lockForUpdate()->findOrFail($id);
            abort_unless($actor->is_active && $this->eligibleReviewer($actor) && $actor->id != $leave->guard_id, 403);
            abort_unless($leave->status === 'Pending', 409, 'รายการนี้สิ้นสุดแล้ว');
            $employee = User::where('parent_id', parentId())->findOrFail($leave->guard_id);
            $chain = json_decode($leave->review_chain ?? $employee->leave_reviewers ?? '[]', true);
            $log = json_decode($leave->review_log ?? '[]', true);
            abort_unless(array_keys($chain) === $this->stages($employee), 409, 'กรุณาตั้งสายอนุมัติใบลา');
            $stage = array_keys($chain)[count($log)] ?? null;
            abort_unless($stage && $this->matchesStage($actor, $stage) && $chain[$stage] === (int) $actor->id, 403, 'ไม่ใช่ลำดับอนุมัติของคุณ');
            $log[] = ['stage' => $stage, 'actor' => $actor->id, 'approved' => $approve, 'at' => now()->toIso8601String()];
            $leave->review_chain = json_encode($chain);
            $leave->review_log = json_encode($log);
            $leave->rejection_reason = $approve ? null : $reason;
            $leave->status = !$approve ? 'Reject' : (count($log) === count($chain) ? 'Approved' : 'Pending');
            $leave->save();
            return $leave;
        });
        $this->notify($result);
        return $result;
    }

    public function notify(Leave $leave): void
    {
        try {
            $employee = User::where('parent_id', $leave->parent_id)->find($leave->guard_id);
            if (!$employee) {
                return;
            }
            $line = app(LineMessagingService::class);
            $templates = app(LineMessageTemplateService::class);
            if ($leave->status === 'Pending') {
                $chain = json_decode($leave->review_chain ?? $employee->leave_reviewers ?? '[]', true);
                $step = count(json_decode($leave->review_log ?? '[]', true));
                $nextId = array_values($chain)[$step] ?? null;
                $reviewer = User::where('is_active', 1)
                    ->where(fn ($q) => $q->where('parent_id', $leave->parent_id)->orWhere('id', $leave->parent_id))
                    ->find($nextId);
                if ($reviewer?->line_user_id && $this->eligibleReviewer($reviewer)) {
                    $line->multicast([$reviewer->line_user_id], $templates->getLeaveRequestMessage($leave, $employee->name), null, 'leave_request');
                }
            } elseif ($employee->line_user_id) {
                $message = $templates->getLeaveStatusUpdateMessage($leave, $employee->name);
                if (app(LeaveApplicantService::class)->isSecurityGuardType($employee->type)) {
                    $line->pushForSecurityGuard($employee->line_user_id, $message);
                } else {
                    $line->multicast([$employee->line_user_id], $message);
                }
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
