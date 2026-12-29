<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalDelegate extends Model
{
    protected $fillable = [
        'parent_id',
        'from_user_id',
        'to_user_id',
        'modules',
        'starts_at',
        'ends_at',
        'note',
    ];

    protected $casts = [
        'modules' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /**
     * Active delegations that grant $userId authority over $fromUserId's approvals.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function activeFor(int $userId, int $parentId, string $module)
    {
        return static::activeQuery($userId, $parentId)
            ->get()
            ->filter(function (self $d) use ($module): bool {
                return empty($d->modules) || in_array($module, $d->modules, true);
            });
    }

    /** มีการมอบหมายที่ยังมีผลอยู่อย่างน้อยหนึ่งรายการ (ไม่แยกโมดูล) — ใช้แสดงเมนูกล่องรออนุมัติ */
    public static function hasActiveFor(int $userId, int $parentId): bool
    {
        return static::activeQuery($userId, $parentId)->exists();
    }

    private static function activeQuery(int $userId, int $parentId)
    {
        return static::query()
            ->where('parent_id', $parentId)
            ->where('to_user_id', $userId)
            ->where(function ($q): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
