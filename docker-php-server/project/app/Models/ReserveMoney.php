<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class ReserveMoney extends Model
{
    use AuditableChanges, Voidable, RecordsApprovalDecisions;

    protected $table = 'reserve_money';

    public const TYPE_GENERAL = 'general';
    public const TYPE_FUEL = 'fuel';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public static $typeLabels = [
        self::TYPE_GENERAL => 'สำรองเบิกเงินทั่วไป',
        self::TYPE_FUEL => 'สำรองเบิกเงินค่าน้ำมัน',
    ];

    public static $statusLabels = [
        self::STATUS_PENDING => 'รออนุมัติ',
        self::STATUS_APPROVED => 'อนุมัติแล้ว',
        self::STATUS_REJECTED => 'ปฏิเสธแล้ว',
    ];

    protected $fillable = [
        'parent_id',
        'created_by',
        'requester_user_id',
        'type',
        'requester_name',
        'reserve_date',
        'transfer_account',
        'account_number',
        'attachments',
        'status',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'reject_reason',
    ];

    protected $casts = [
        'reserve_date' => 'date',
        'attachments' => 'array',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(ReserveMoneyItem::class)->orderBy('sort_order');
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->items->sum('amount');
    }

    public function isGeneral(): bool
    {
        return $this->type === self::TYPE_GENERAL;
    }

    public function isFuel(): bool
    {
        return $this->type === self::TYPE_FUEL;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function approver()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    public function requesterUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'requester_user_id');
    }

    public function requesterDisplayName(): string
    {
        return (string) ($this->requesterUser?->name ?? $this->requester_name ?? '-');
    }
}
