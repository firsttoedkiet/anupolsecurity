<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Collection;

class UserListRepository
{
    /**
     * รายการผู้ใช้ตามหน้า index — super admin เห็น owner (ลูกค้า tenant); ผู้ใช้ทั่วไปเห็นผู้ใช้ภายใต้ tenant (ไม่รวม client / security guard)
     *
     * @return Collection<int, User>
     */
    public function forExport(int $parentId, bool $isSuperAdmin): Collection
    {
        if ($isSuperAdmin) {
            return User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'owner')
                ->with('subscriptions')
                ->orderBy('id', 'desc')
                ->get();
        }

        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', ['client', 'security guard'])
            ->orderBy('id', 'desc')
            ->get();
    }
}
