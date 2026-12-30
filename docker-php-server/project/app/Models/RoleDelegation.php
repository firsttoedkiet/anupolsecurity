<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Services\RoleDelegationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/** บทบาทที่มอบให้ผู้อื่นใช้ชั่วคราว (Feedback #22) */
class RoleDelegation extends Model
{
    use AuditableChanges;

    public const PENDING = 'pending_approval';
    public const SCHEDULED = 'scheduled';
    public const ACTIVE = 'active';
    public const EXPIRED = 'expired';
    public const REVOKED = 'revoked';
    public const REJECTED = 'rejected';

    /** สถานะที่ยังจองช่วงเวลาของผู้รับมอบ */
    public const OPEN = [self::PENDING, self::SCHEDULED, self::ACTIVE];

    protected $fillable = [
        'parent_id', 'delegator_id', 'delegatee_id', 'delegated_role_id', 'leave_id', 'starts_at', 'ends_at', 'status', 'reason',
        'created_by', 'approved_by', 'approved_at', 'revoked_by', 'revoked_at', 'revoke_reason',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'approved_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $forget = fn () => app(RoleDelegationService::class)->forget();
        static::saved($forget);
        static::deleted($forget);
    }

    /** อนุมัติแล้วและอยู่ในช่วงเวลา ไม่ต้องรอให้งานตามเวลาเปลี่ยนสถานะก่อน */
    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::SCHEDULED, self::ACTIVE])
            ->whereNotNull('approved_by')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true) && $this->ends_at->isFuture();
    }

    /** @return array{0: string, 1: string} ข้อความและสีป้าย ตามเวลาจริง */
    public function statusBadge(): array
    {
        $status = in_array($this->status, self::OPEN, true) && $this->ends_at->isPast() ? self::EXPIRED : $this->status;
        if ($status === self::SCHEDULED && $this->starts_at->isPast()) {
            $status = self::ACTIVE;
        }

        return [
            self::PENDING => [__('รออนุมัติ'), 'bg-warning'],
            self::SCHEDULED => [__('รอถึงเวลาเริ่ม'), 'bg-info'],
            self::ACTIVE => [__('ใช้งานอยู่'), 'bg-success'],
            self::EXPIRED => [__('หมดเวลาแล้ว'), 'bg-dark'],
            self::REVOKED => [__('ยกเลิกแล้ว'), 'bg-dark'],
            self::REJECTED => [__('ไม่อนุมัติ'), 'bg-danger'],
        ][$status];
    }

    public function delegator()
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    public function delegatee()
    {
        return $this->belongsTo(User::class, 'delegatee_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'delegated_role_id');
    }

    public function leave()
    {
        return $this->belongsTo(Leave::class);
    }
}
