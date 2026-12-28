<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $guard_id
 * @property int|null $parent_id
 * @property string|null $position
 * @property string|null $employee_code
 * @property string|null $department
 * @property string|null $division
 * @property string|null $leave_type
 * @property string|null $leave_unit
 * @property string|null $start_date
 * @property string|null $end_date
 * @property \Illuminate\Support\Carbon|null $hourly_leave_date
 * @property string|null $hourly_from_time
 * @property string|null $hourly_to_time
 * @property float|string|null $hourly_hours
 * @property int|float|null $total_days
 * @property \Illuminate\Support\Carbon|null $return_to_work_date
 * @property string|null $reason
 * @property string|null $contact_during_leave
 * @property string|null $attachment
 * @property string|null $signed_attachment
 * @property string|null $sign_applicant
 * @property string|null $sign_inspector_line
 * @property string|null $sign_approver_level1
 * @property string|null $sign_approver_level2
 * @property string|null $sign_approver_level3
 * @property string|null $sign_approver_level4
 * @property string|null $status
 * @property string|null $document_number
 * @property string|null $received_by
 * @property \Illuminate\Support\Carbon|null $received_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class Leave extends Model
{
    use HasFactory, AuditableChanges, Voidable, RecordsApprovalDecisions;
    protected $fillable = [
        'guard_id',
        'position',
        'employee_code',
        'department',
        'division',
        'leave_type',
        'leave_unit',
        'start_date',
        'end_date',
        'hourly_leave_date',
        'hourly_from_time',
        'hourly_to_time',
        'hourly_hours',
        'total_days',
        'return_to_work_date',
        'reason',
        'contact_during_leave',
        'attachment',
        'signed_attachment',
        'sign_applicant',
        'sign_inspector_line',
        'sign_approver_level1',
        'sign_approver_level2',
        'sign_approver_level3',
        'sign_approver_level4',
        'status',
        'approved_by',
        'reject_reason',
        'document_number',
        'received_by',
        'received_at',
        'parent_id',
    ];

    protected $casts = [
        'hourly_leave_date' => 'date',
        'return_to_work_date' => 'date',
        'received_at' => 'datetime',
    ];
    public function user()
    {
        return $this->hasOne('App\Models\Guard', 'id', 'guard_id');
    }
    public function guards()
    {
        return $this->hasOne('App\Models\User', 'id', 'guard_id');
    }
}
