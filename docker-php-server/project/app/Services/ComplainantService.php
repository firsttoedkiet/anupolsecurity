<?php

namespace App\Services;

use App\Models\complainant;
use App\Models\ComplainantattAchment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ComplainantService
{
    public const PRIORITY_LABELS = [
        'low' => 'ต่ำ',
        'medium' => 'ปานกลาง',
        'high' => 'สูง',
    ];

    public const STATUS_LABELS = [
        'pending' => 'รอดำเนินการ',
        'inprogress' => 'กำลังดำเนินการ',
        'resolved' => 'แก้ไขแล้ว',
        'closed' => 'ปิด',
    ];

    public const SELECTABLE_TYPES_EXCLUDED = ['super admin', 'tenant', 'maintainer'];

    public function isSecurityGuard(User $user): bool
    {
        return in_array($user->type ?? '', ['security guard', 'security_guard'], true);
    }

    /** รปภ. ยื่นร้องเรียนได้แม้ role ไม่มี permission create complainant */
    public function userCanCreateComplaint(User $user): bool
    {
        return $user->can('create complainant') || $this->isSecurityGuard($user);
    }

    public function userCanManageComplaints(User $user): bool
    {
        if ($this->isSecurityGuard($user)) {
            return false;
        }

        return $user->type === 'owner'
            || $user->can('manage complainant')
            || $user->can('edit complainant');
    }

    public function userCanEditStatus(User $user): bool
    {
        return ! $this->isSecurityGuard($user)
            && ($user->can('edit complainant') || $user->can('manage complainant'));
    }

    /**
     * เรื่องที่เกี่ยวข้องกับผู้ใช้ — รายงานโดยตัวเอง หรือถูกร้องเรียนต่อ
     */
    public function applyRelatedComplaintsScope(Builder $query, User $user): Builder
    {
        return $query->where(function ($q) use ($user) {
            $q->where('reported_by_id', $user->id)
                ->orWhere('against_id', $user->id);
        });
    }

    public function applyListVisibilityScope(Builder $query, User $user): Builder
    {
        if ($this->isSecurityGuard($user) || ! $this->userCanManageComplaints($user)) {
            return $this->applyRelatedComplaintsScope($query, $user);
        }

        return $query;
    }

    public function userCanViewItem(complainant $item, User $user): bool
    {
        if ($this->userCanManageComplaints($user)) {
            return true;
        }

        return (int) $item->reported_by_id === (int) $user->id
            || (int) $item->against_id === (int) $user->id;
    }

    public function updateStatus(int $parentId, int $complaintId, string $status, User $user): complainant
    {
        if (! $this->userCanEditStatus($user)) {
            throw ValidationException::withMessages([
                'status' => __('Permission denied.'),
            ]);
        }

        if (! array_key_exists($status, self::STATUS_LABELS)) {
            throw ValidationException::withMessages([
                'status' => __('Invalid status selected.'),
            ]);
        }

        $item = complainant::where('parent_id', $parentId)->find($complaintId);
        if (! $item) {
            throw ValidationException::withMessages([
                'id' => __('complainant not found.'),
            ]);
        }

        if (! $this->userCanViewItem($item, $user)) {
            throw ValidationException::withMessages([
                'id' => __('Permission denied.'),
            ]);
        }

        if ($this->isSecurityGuard($user)) {
            throw ValidationException::withMessages([
                'status' => __('Permission denied.'),
            ]);
        }

        $item->status = $status;
        $item->save();

        return $item->fresh(['reportedUserData:id,name', 'againstUserData:id,name', 'complainantAttachments']);
    }

    public function selectableUsersQuery(int $parentId): Builder
    {
        return User::query()
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)
                    ->orWhere('id', $parentId);
            })
            ->whereNotIn('type', self::SELECTABLE_TYPES_EXCLUDED)
            ->orderBy('name');
    }

    /**
     * @return array<int|string, string>
     */
    public function usersForSelect(int $parentId): array
    {
        return $this->selectableUsersQuery($parentId)
            ->pluck('name', 'id')
            ->prepend(__('Select User'), '')
            ->all();
    }

    public function assertSelectableUser(int $parentId, int $userId, string $attribute): void
    {
        if ($userId <= 0 || ! $this->selectableUsersQuery($parentId)->where('id', $userId)->exists()) {
            throw ValidationException::withMessages([
                $attribute => __('Invalid user selected.'),
            ]);
        }
    }

    /**
     * @return array{
     *     users: array<int, array{id: int, name: string}>,
     *     priorities: array<int, array{value: string, label: string}>,
     *     reported_by_id: int,
     *     reported_by_name: string
     * }
     */
    public function formDataForApi(int $parentId, User $authUser): array
    {
        $users = $this->selectableUsersQuery($parentId)
            ->where('id', '!=', $authUser->id)
            ->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => (int) $u->id, 'name' => (string) $u->name])
            ->values()
            ->all();

        $priorities = collect(self::PRIORITY_LABELS)
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();

        return [
            'users' => $users,
            'priorities' => $priorities,
            'reported_by_id' => (int) $authUser->id,
            'reported_by_name' => (string) $authUser->name,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int, UploadedFile>  $attachments
     */
    public function create(int $parentId, array $input, array $attachments = []): complainant
    {
        $reportedById = (int) ($input['reported_by_id'] ?? 0);
        $againstId = (int) ($input['against_id'] ?? 0);

        $this->assertSelectableUser($parentId, $reportedById, 'reported_by_id');
        $this->assertSelectableUser($parentId, $againstId, 'against_id');

        $priority = (string) ($input['priority'] ?? 'medium');
        if (! array_key_exists($priority, self::PRIORITY_LABELS)) {
            throw ValidationException::withMessages([
                'priority' => __('Invalid priority selected.'),
            ]);
        }

        $complainant = new complainant();
        $complainant->reported_by_id = $reportedById;
        $complainant->against_id = $againstId;
        $complainant->title = (string) ($input['title'] ?? '');
        $complainant->description = (string) ($input['description'] ?? '');
        $complainant->priority = $priority;
        $complainant->status = 'pending';
        $complainant->parent_id = $parentId;
        $complainant->save();

        foreach ($attachments as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $imageFilenameWithExt = $file->getClientOriginalName();
            $imageFilename = pathinfo($imageFilenameWithExt, PATHINFO_FILENAME);
            $imageExtension = $file->getClientOriginalExtension();
            $imageFileName = $imageFilename.'_'.time().'_'.uniqid().'.'.$imageExtension;

            $file->storeAs('upload/complainant', $imageFileName, 'public');

            $attachment = new ComplainantattAchment();
            $attachment->complaint_id = $complainant->id;
            $attachment->file = 'upload/complainant/'.$imageFileName;
            $attachment->save();
        }

        return $complainant;
    }
}
