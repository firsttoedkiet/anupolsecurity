<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class ContractUser extends Model
{
    use AuditableChanges, Voidable;

    protected $table = 'contract_users';

    protected $fillable = [
        'contract_number',
        'user_id',
        'title_prefix',
        'position_type',
        'position_other',
        'unit_name',
        'start_date',
        'end_date',
        'hourly_rate',
        'employee_signature',
        'employer_signature',
        'witness1_signature',
        'witness2_signature',
        'employer_signer_name',
        'witness1_name',
        'witness2_name',
        'signed_attachment',
        'parent_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    const TITLE_PREFIXES = [
        'นาย' => 'นาย',
        'นาง' => 'นาง',
        'นางสาว' => 'นางสาว',
    ];

    const POSITION_TYPES = [
        'manager' => 'ผู้จัดการหน่วยงาน',
        'patrol' => 'สายตรวจ',
        'other' => 'อื่นๆ (ระบุ)',
        'supervisor' => 'หัวหน้าชุดพนักงานรักษาความปลอดภัย',
        'security_guard' => 'พนักงานรักษาความปลอดภัย',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function getPositionLabelAttribute(): string
    {
        if ($this->position_type === 'other' && $this->position_other) {
            return $this->position_other;
        }
        return self::POSITION_TYPES[$this->position_type] ?? '-';
    }

    public function getDurationAttribute(): array
    {
        if (!$this->start_date || !$this->end_date) {
            return ['years' => 0, 'months' => 0, 'days' => 0];
        }
        $start = \Carbon\Carbon::parse($this->start_date);
        $end = \Carbon\Carbon::parse($this->end_date);
        $diff = $start->diff($end);
        return [
            'years' => $diff->y,
            'months' => $diff->m,
            'days' => $diff->d,
        ];
    }
}
