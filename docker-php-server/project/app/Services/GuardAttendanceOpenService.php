<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;

class GuardAttendanceOpenService
{
    /**
     * แถว attendance ที่ยังไม่มี end_time (รวมกะข้ามคืนที่ date เป็นวันก่อน)
     * ถ้ามีหลายแถวค้าง ใช้แถวล่าสุดก่อน (LIFO)
     */
    public function findLatestOpen(User $user): ?Attendance
    {
        return Attendance::query()
            ->where('guard_id', $user->id)
            ->where('parent_id', $user->parent_id)
            ->whereNull('end_time')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();
    }
}
