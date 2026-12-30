<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SiteSurveyInfo extends Model
{
    use AuditableChanges, Voidable;

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PATROL_ASSIGNED = 'patrol_assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PATROL_COMPLETED = 'patrol_completed';

    public const STATUS_PATROL_RETURNED = 'patrol_returned';

    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'survey_no',
        'parent_id',
        'client_id',
        'client_location_id',
        'website_quote_request_id',
        'quotation_id',
        'status',
        'requested_by',
        'assigned_to',
        'patrol_user_id',
        'patrol_assigned_at',
        'patrol_accepted_at',
        'patrol_started_at',
        'patrol_draft_saved_at',
        'patrol_submitted_at',
        'op_review_status',
        'op_review_note',
        'op_reviewed_by',
        'op_reviewed_at',
        'appointment_at',
        'guard_headcount',
        'shift_info',
        'equipment_notes',
        'equipment_items',
        'special_points',
        'survey_result_notes',
        'surveyed_at',
        'establishment_name',
        'survey_date',
        'location',
        'latitude',
        'longitude',
        'employer_representative',
        'representative_phone',
        'contact_person',
        'contact_phone',
        'establishment_type',
        'area_size',
        'building_percentage_info',
        'entrance_exit_info',
        'restricted_areas',
        'fence_wall_details',
        'building_count',
        'energy_source',
        'resident_employee_count',
        'security_guard_count',
        'property_loss_history',
        'internal_construction_status',
        'external_connection_details',
        'local_influence_impact',
        'establishment_policy',
        'barrier_use',
        'lighting',
        'communication',
        'alarm_system',
        'training_focus',
        'person_vehicle_control',
        'inspection_measures',
        'record_keeping',
        'vulnerable_points',
        'location_map_path',
        'surveyor_name',
        'surveyor_signature_image',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'survey_date' => 'date',
        'appointment_at' => 'datetime',
        'surveyed_at' => 'datetime',
        'patrol_assigned_at' => 'datetime',
        'patrol_accepted_at' => 'datetime',
        'patrol_started_at' => 'datetime',
        'patrol_draft_saved_at' => 'datetime',
        'patrol_submitted_at' => 'datetime',
        'op_reviewed_at' => 'datetime',
        'equipment_items' => 'array',
        'guard_headcount' => 'integer',
    ];

    /** บทบาทที่ทำงานกับใบสำรวจของทั้งบริษัท สายตรวจที่ถือหรือรับมอบบทบาทเหล่านี้จึงไม่ถูกจำกัด */
    private const COMPANY_WIDE_ROLES = ['super admin', 'owner', 'ceo', 'manager', 'operations', 'marketing', 'marketing manager'];

    /** สายตรวจเห็นเฉพาะใบสำรวจของตัวเอง ไม่ว่าบทบาท Patrol จะถูกติ๊กสิทธิ์ใบสำรวจข้อใดไว้ */
    public static function limitedToOwn(?User $user): bool
    {
        if (!$user || $user->hasEffectiveRole(self::COMPANY_WIDE_ROLES)) {
            return false;
        }

        $patrolNames = array_merge(['patrol', 'สายตรวจ', (string) config('patrol.role_name')], (array) config('patrol.additional_roles', []));
        $patrolNames = array_map(fn ($name) => \App\Support\AccountType::normalize($name), $patrolNames);

        return $user->getRoleNames()->push((string) $user->type)
            ->contains(fn ($name) => in_array(\App\Support\AccountType::normalize($name), $patrolNames, true));
    }

    /**
     * ใช้ทุกครั้งที่ค้นใบสำรวจมาแสดง สายตรวจได้เฉพาะใบที่มอบหมายให้ตัวเอง
     * และใบที่ตัวเองสร้างซึ่งยังไม่มีสายตรวจ
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (!self::limitedToOwn($user)) {
            return $query;
        }

        return $query->where(fn (Builder $own) => $own
            ->where('patrol_user_id', $user->id)
            ->orWhere(fn (Builder $created) => $created->whereNull('patrol_user_id')->where('requested_by', $user->id)));
    }

    /** สายตรวจต้องกดรับงานก่อนกรอกผล รวมถึงงานที่ฝ่ายปฏิบัติการส่งกลับให้แก้ไข */
    public function needsPatrolAcceptance(): bool
    {
        return in_array($this->status, [self::STATUS_PATROL_ASSIGNED, self::STATUS_PATROL_RETURNED], true)
            || ($this->status === self::STATUS_IN_PROGRESS && $this->patrol_accepted_at === null);
    }

    public function patrolUser()
    {
        return $this->belongsTo(User::class, 'patrol_user_id');
    }

    public function opReviewer()
    {
        return $this->belongsTo(User::class, 'op_reviewed_by');
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function clientLocation()
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function lead()
    {
        return $this->belongsTo(WebsiteQuoteRequest::class, 'website_quote_request_id');
    }

    /**
     * CMK-07: ฟอร์มบันทึกผลสำรวจเปิดได้เฉพาะสายตรวจเจ้าของงาน (และ owner/super admin) ไม่รวมฝ่ายปฏิบัติการ
     */
    public function canOpenPatrolForm(User $user): bool
    {
        $type = strtolower(trim((string) $user->type));
        if (in_array($type, ['super admin', 'owner'], true)) {
            return true;
        }
        if (str_contains($type, 'operation') || $user->hasAnyRole(['Operations', 'Test - Operations'])) {
            return false;
        }

        return !empty($this->patrol_user_id) && (int) $this->patrol_user_id === (int) $user->id;
    }
}
