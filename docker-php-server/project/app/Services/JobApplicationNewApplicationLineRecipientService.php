<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class JobApplicationNewApplicationLineRecipientService
{
    /**
     * ผู้รับแจ้งเตือน LINE เมื่อมีใบสมัครงานใหม่: ผู้ใช้ภายใต้ tenant ที่มีสิทธิ์ manage job application และผูก LINE แล้ว
     */
    public function usersForNewApplicationNotification(int $tenantParentId): Collection
    {
        return User::query()
            ->permission('manage job application')
            ->where(function ($q) use ($tenantParentId) {
                $q->where('id', $tenantParentId)
                    ->orWhere('parent_id', $tenantParentId);
            })
            ->whereNotNull('line_user_id')
            ->where('line_user_id', '!=', '')
            ->get()
            ->unique('id');
    }
}
