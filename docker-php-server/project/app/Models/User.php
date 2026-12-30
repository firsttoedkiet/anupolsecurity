<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Lab404\Impersonate\Models\Impersonate;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

use App\Models\Concerns\AuditableChanges;

class User extends Authenticatable
{
    use AuditableChanges;
    use HasApiTokens, HasRoles, HasFactory;
    use Notifiable;
    use Impersonate;


    protected $fillable = [
        'name',
        'email',
        'type',
        'profile',
        'phone_number',
        'bank_account_number',
        'bank_account_holder',
        'deduct_social_security',
        'deduct_withholding_tax',
        'lang',
        'subscription',
        'subscription_expire_date',
        'parent_id',
        'tenant_root_user_id',
        'password',
        'twofa_secret',
        'is_active',
        'line_user_id',
    ];


    protected $hidden = [
        'password',
        'e_signature_path',
        'remember_token',
        'leave_reviewers',
    ];


    protected $casts = [
        'email_verified_at' => 'datetime',
        'deduct_social_security' => 'boolean',
        'deduct_withholding_tax' => 'boolean',
    ];

    public function canImpersonate()
    {
        // Example: Only admins can impersonate others
        return $this->type == 'super admin';
    }

    /**
     * อนุมัติ/ปฏิเสธใบสมัครงาน — เทียบจาก users.type โดยไม่สนใจตัวพิมพ์และช่องว่าง
     * รวม: super admin, owner, manager, hr, ceo, hr(golf), hr(tip), it(hr)
     */
    public function canApproveJobApplication(): bool
    {
        if ($this->delegatedRoleNames()->isNotEmpty() && $this->actsAsType(['owner', 'manager', 'hr', 'ceo', 'it(hr)'])) {
            return true;
        }

        $normalized = self::normalizedUserTypeForJobApplicationApproval($this->type);

        $allowed = [
            'superadmin',
            'owner',
            'manager',
            'hr',
            'ceo',
            'hr(golf)',
            'hr(tip)',
            'it(hr)',
        ];

        return in_array($normalized, $allowed, true);
    }

    public static function normalizedUserTypeForJobApplicationApproval(?string $type): string
    {
        if ($type === null || $type === '') {
            return '';
        }

        return strtolower(preg_replace('/\s+/u', '', trim($type)));
    }

    public function totalUser()
    {
        return User::whereNotIn('type', ['tenant', 'maintainer'])->where('parent_id', $this->id)->count();
    }
    public function totalGuard()
    {
        return User::where('type', 'security guard')->where('parent_id', $this->id)->count();
    }
    public function totalClient()
    {
        return User::where('type', 'client')->where('parent_id', $this->id)->count();
    }

    public function totalContact()
    {
        return Contact::where('parent_id', '=', parentId())->count();
    }

    public function UserContract()
    {
        return Contract::where('user_id', '=', $this->id)->OrderBy('id', 'desc')->first();
    }

    public function roleWiseUserCount($role)
    {
        return User::where('type', $role)->where('parent_id', parentId())->count();
    }

    public static function getDevice($user)
    {
        $mobileType = '/(?:phone|windows\s+phone|ipod|blackberry|(?:android|bb\d+|meego|silk|googlebot) .+? mobile|palm|windows\s+ce|opera mini|avantgo|mobilesafari|docomo)/i';
        $tabletType = '/(?:ipad|playbook|(?:android|bb\d+|meego|silk)(?! .+? mobile))/i';
        if (preg_match_all($mobileType, $user)) {
            return 'mobile';
        } else {
            if (preg_match_all($tabletType, $user)) {
                return 'tablet';
            } else {
                return 'desktop';
            }
        }
    }

    public function subscriptions()
    {
        return $this->hasOne('App\Models\Subscription', 'id', 'subscription');
    }

    public static $systemModules = [
        'user',
        'guard',
        'client',
        'incident',
        'duty type',
        'duty time',
        'parameter zone',
        'scheduling',
        'client user assignment',
        'user time attendance',
        'leave',
        'day off',
        'expense',
        'stock',
        'stock count',
        'stock category',
        'warehouse',
        'stock movement',
        'stock requisition',
        'purchase request',
        'purchase order',
        'goods receipt',
        'vendor selection',
        'vendor evaluation record',
        'unit asset register',
        'asset inspection',
        'asset handover',
        'asset incident report',
        'safect stock report',
        'job description',
        'resignation form',
        'referral form',
        'attendance',
        'check-in',
        'spot check',
        'patrol work',
        'complainant',
        'contract',
        'security employment contract',
        'employment confirmation',
        'audit checklist',
        'audit checklist question',
        'objective report',
        'document request',
        'purchase tax report',
        'contract user',
        'payroll',
        'user payroll',
        'payroll documents',
        'employee working summary',
        'invoice-new',
        'receipt',
        'quotation',
        'job application',
        'contact',
        'note',
        'notification',
        'logged history',
        'settings',
        'assessment form',
        'satisfaction assessment form',
        'satisfaction assessment',
        'performance assessment',
        'employer meeting report',
        'guard inspection report',
        'patrol operation plan',
        'patrol operation record',
        'daily incident report',
        'third party record',
        'accept the debt',
        'measure risk level',
        'withdraw money',
        'guard training',
        'training',
        'pnd3',
        'social security',
        'reserve money',
        'document registration',
        'risk assessment register',
        'employee performance form',
        'personnel development plan',
        'customer satisfaction form',
        'site survey info',
        'register of purpose',
        'list of event participants',
        'list of internal auditors',
        'internal audit schedule',
        'internal audit plan',
        'basic customer information',
        'corrective action request log',
        'corrective action request document',
        'feedback record',
        'management plan document',
        'permanent employee register',
        'knowledge register',
        'credit note tax invoice',
        'calibration history',
        'website quote request',
        'abnormal incident report',
        'personnel request',
        'personnel verification',
        'disciplinary action',
        'external training request',
        'central vehicle request',
        'profit loss',
        'marketing dashboard',
        'marketing document',
        'contract addendum',
    ];

    public function thirdPartyRecords()
    {
        return $this->hasMany(ThirdPartyRecord::class, 'parent_id', 'id');
    }

    public function measureRiskLevels()
    {
        return $this->hasMany(MeasureRiskLevel::class, 'parent_id', 'id');
    }

    public function parameterZones()
    {
        return $this->hasMany(ParameterZone::class, 'parent_id', 'id');
    }

    public function dailyIncidentReports()
    {
        return $this->hasMany(DailyIncidentReport::class, 'guard_id', 'id');
    }

    public function SubscriptionLeftDay()
    {
        $Subscription = Subscription::find($this->subscription);
        if ($Subscription === null) {
            return '<span class="text-muted">—</span>';
        }
        if ($Subscription->interval == 'Unlimited') {
            $return = '<span class="text-success">' . __('Unlimited Days Left') . '</span>';
        } else {
            $date1 = date_create(date('Y-m-d'));
            $date2 = date_create($this->subscription_expire_date);
            $diff = date_diff($date1, $date2);
            $days = $diff->format("%R%a");
            if ($days > 0) {
                $return = '<span class="text-success">' . $days . __(' Days Left') . '</span>';
            } else {
                $return = '<span class="text-danger">' . $days . __(' Days Left') . '</span>';
            }
        }


        return $return;
    }

    public function guards()
    {
        return $this->hasOne('App\Models\Guard', 'user_id', 'id');
    }

    public function patrolUserProfile()
    {
        return $this->hasOne('App\Models\PatrolUserProfile', 'user_id', 'id');
    }

    public function schedulings()
    {
        return $this->hasMany('App\Models\Scheduling', 'guard_id', 'id');
    }

    /**
     * มอบหมายงานล่าสุดของรปภ. (แถว scheduling ที่ id สูงสุดต่อรปภ.)
     * ต้องจำกัด parent_id ตอน eager load (เช่น where schedulings.parent_id = tenant) — ห้ามใช้ whereColumn กับ users เพราะ subquery ของ latestOfMany ไม่ join users
     */
    public function latestSchedulingAsGuard()
    {
        return $this->hasOne(Scheduling::class, 'guard_id')->latestOfMany('id');
    }

    /**
     * ตารางงานที่ลูกค้า (User type client) นี้เป็นฝ่ายว่าจ้าง
     */
    public function schedulingsAsClient()
    {
        return $this->hasMany('App\Models\Scheduling', 'client', 'id');
    }

    public function clientAssignmentsAsAssignee()
    {
        return $this->hasMany(ClientUserAssignment::class, 'user_id');
    }

    public function clientAssignmentsAsClient()
    {
        return $this->hasMany(ClientUserAssignment::class, 'client_id');
    }

    public function assignedClientUsers()
    {
        return $this->belongsToMany(User::class, 'client_user_assignments', 'user_id', 'client_id')
            ->withPivot('parent_id')
            ->withTimestamps();
    }

    public function userTimeAttendances()
    {
        return $this->hasMany(UserTimeAttendance::class, 'user_id');
    }

    public function userDayOffEntries()
    {
        return $this->hasMany(UserDayOffEntry::class, 'user_id');
    }

    public function clients()
    {
        return $this->hasOne('App\Models\Client', 'user_id', 'id');
    }

    public function trainings()
    {

        return $this->hasMany('App\Models\GuardTraining', 'user_id', 'id');
    }

    public function trainingEnrollments()
    {
        return $this->hasMany(\App\Models\Training\TrainingEnrollment::class, 'user_id');
    }

    public function arms()
    {
        return $this->hasMany('App\Models\GuardArms', 'user_id', 'id');
    }

    public function purchaseRequests()
    {
        return $this->hasMany(PurchaseRequest::class, 'requester_id', 'id');
    }

    public function goodsReceipts()
    {
        return $this->hasMany(GoodsReceipt::class, 'created_by', 'id');
    }

    public function assetInspectionsAsInspector()
    {
        return $this->hasMany(AssetInspection::class, 'inspector_id', 'id');
    }

    public function assetInspectionsAsPurchaser()
    {
        return $this->hasMany(AssetInspection::class, 'purchaser_id', 'id');
    }

    public function checkInRecords()
    {
        return $this->hasMany(CheckInRecord::class);
    }

    public function assignedCheckInLocations()
    {
        return $this->belongsToMany(CheckInLocation::class, 'check_in_location_user', 'user_id', 'check_in_location_id')
            ->withPivot('parent_id')
            ->withTimestamps();
    }

    /** สถานที่เช็คอินที่ user นี้เป็นคนรับผิดชอบ (มีสิทธิ์ดูยอดรวม) */
    public function responsibleCheckInLocations()
    {
        return $this->belongsToMany(CheckInLocation::class, 'check_in_location_responsible_user', 'user_id', 'check_in_location_id')
            ->withPivot('parent_id')
            ->withTimestamps();
    }

    /** สัญญาว่าจ้างรักษาความปลอดภัยภายใต้ tenant (parent_id) */
    public function securityEmploymentContracts()
    {
        return $this->hasMany(SecurityEmploymentContract::class, 'parent_id');
    }

    public function createdSecurityEmploymentContracts()
    {
        return $this->hasMany(SecurityEmploymentContract::class, 'created_by');
    }

    public function updatedSecurityEmploymentContracts()
    {
        return $this->hasMany(SecurityEmploymentContract::class, 'updated_by');
    }

    /** รายงานแจ้งเหตุทรัพย์สิน ภายใต้ tenant (parent_id) */
    public function assetIncidentReports()
    {
        return $this->hasMany(AssetIncidentReport::class, 'parent_id');
    }

    /** รายงานที่สถานที่เกิดเหตุเป็นหน่วยงาน (ลูกค้า) นี้ */
    public function assetIncidentReportsAsIncidentClient()
    {
        return $this->hasMany(AssetIncidentReport::class, 'client_id');
    }

    /** รายงานที่ผู้ใช้เป็นผู้บันทึก */
    public function assetIncidentReportsAsReporter()
    {
        return $this->hasMany(AssetIncidentReport::class, 'reporter_user_id');
    }

    /**
     * ราคาในใบเสนอราคาและสัญญา: เฉพาะผู้ที่มีสิทธิ์เอกสารนั้นหรืองานวางบิล
     */
    public function canViewDocumentPrices(): bool
    {
        if ($this->type === 'client') {
            return false;
        }

        return in_array($this->type, ['owner', 'super admin'], true) || $this->canAny([
            'manage marketing workspace',
            'manage quotation',
            'show quotation',
            'manage security employment contract',
            'show security employment contract',
            'manage invoice-new',
            'show invoice-new',
        ]);
    }

    /** เฉพาะบัญชีในบริษัทของผู้ใช้ที่ล็อกอิน (ผู้ดูแลแพลตฟอร์มเห็นทุกบริษัท) ใช้ทุกครั้งที่ค้นบัญชีจาก id ใน URL */
    public function scopeInCurrentCompany($query)
    {
        if (\Auth::user()->type === 'super admin') {
            return $query;
        }

        return $query->where($this->qualifyColumn('parent_id'), parentId());
    }

    // ==================== บทบาทที่รับมอบชั่วคราว (Feedback #22) ====================

    /** @return \Illuminate\Support\Collection<int, RoleDelegation> */
    public function activeRoleDelegations(): \Illuminate\Support\Collection
    {
        return app(\App\Services\RoleDelegationService::class)->activeForUser($this);
    }

    /** @return \Illuminate\Support\Collection<int, string> */
    public function delegatedRoleNames(): \Illuminate\Support\Collection
    {
        return $this->activeRoleDelegations()->map(fn (RoleDelegation $d) => (string) $d->role->name)->unique()->values();
    }

    /** ชื่อบทบาทในระบบสิทธิ์ ประเภทบัญชี และบทบาทที่รับมอบอยู่ */
    public function effectiveRoleNames(): \Illuminate\Support\Collection
    {
        return $this->getRoleNames()->push((string) $this->type)->merge($this->delegatedRoleNames())->filter()->unique()->values();
    }

    /** @param string|list<string> $roles */
    public function hasEffectiveRole(string|array $roles): bool
    {
        return $this->matchesRoleName($this->effectiveRoleNames(), (array) $roles);
    }

    /**
     * แทนการเทียบ users.type โดยตรง: ประเภทบัญชีของตัวเอง หรือบทบาทที่รับมอบอยู่
     * ใช้กับการอนุญาตเท่านั้น ห้ามใช้หารหัสบริษัท
     *
     * @param list<string> $types ตัวพิมพ์เล็ก
     */
    public function actsAsType(array $types): bool
    {
        return in_array(strtolower(trim((string) $this->type)), $types, true)
            || $this->matchesRoleName($this->delegatedRoleNames(), $types);
    }

    public function hasEffectivePermission(string $permission): bool
    {
        return $this->can($permission);
    }

    /** @return \Illuminate\Support\Collection<int, string> */
    public function allEffectivePermissions(): \Illuminate\Support\Collection
    {
        return $this->getAllPermissions()->pluck('name')
            ->merge(app(\App\Services\RoleDelegationService::class)->delegatedPermissionsForUser($this))
            ->unique()->values();
    }

    /** @param list<string> $wanted */
    private function matchesRoleName(\Illuminate\Support\Collection $names, array $wanted): bool
    {
        $wanted = array_map(fn ($name) => strtolower(trim($name)), $wanted);

        return $names->contains(fn ($name) => in_array(strtolower(trim($name)), $wanted, true)
            || in_array(\App\Support\AccountType::normalize($name), $wanted, true));
    }
}
