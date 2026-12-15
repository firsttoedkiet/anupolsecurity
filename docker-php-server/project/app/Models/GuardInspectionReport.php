<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuardInspectionReport extends Model
{
    protected $fillable = [
        'parent_id',
        'operations_officer_user_id',
        'client_id',
        'operations_officer',
        'area',
        'inspection_date',
    ];

    protected $casts = [
        'inspection_date' => 'date',
    ];

    public function rows(): HasMany
    {
        return $this->hasMany(GuardInspectionReportRow::class)->orderBy('sort_order');
    }

    public function operationsOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operations_officer_user_id');
    }

    /** หน่วยงาน — ลูกค้า (users.type = client) เช่นเดียวกับ scheduling / client list */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** ชื่อหน่วยงานสำหรับแสดง (สอดคล้องชื่อลูกค้า) */
    public function areaDisplay(): string
    {
        if ($this->client_id) {
            $name = $this->client?->name;
            if ($name !== null && $name !== '') {
                return (string) $name;
            }
        }

        return (string) ($this->area ?? '');
    }

    public function operationsOfficerName(): string
    {
        if ($this->operations_officer_user_id) {
            $name = $this->operationsOfficer?->name;
            if ($name !== null && $name !== '') {
                return (string) $name;
            }
        }

        return (string) ($this->operations_officer ?? '');
    }
}
