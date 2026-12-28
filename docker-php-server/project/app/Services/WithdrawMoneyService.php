<?php

namespace App\Services;

use App\Data\WithdrawMoneyUnifiedIndexRow;
use App\Models\GeneralSetting;
use App\Models\ReserveMoney;
use App\Models\WithdrawMoney;
use App\Models\User;
use App\Repositories\ExpenseRepository;
use App\Repositories\WithdrawMoneyRepository;
use App\Support\BuddhistEraYearNormalizer;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class WithdrawMoneyService
{
    public const REQUEST_ATTACHMENT_UPLOAD_PATH = 'upload/withdraw-money-request';
    public const TIER_NEW = 'new';
    public const TIER_UNDER_2_MONTHS = 'under_2_months';
    public const TIER_OVER_2_MONTHS = 'over_2_months';

    /** รปภ. เข้าใหม่ — ไม่เกิน 200 ต่อวัน และไม่เกิน 7 ครั้งต่อสัปดาห์ (ช่วง 7 วันแรก / ก่อนย้ายระดับ) */
    private const NEW_DAILY_CAP = 200.0;

    private const NEW_MAX_WITHDRAWALS_PER_ISO_WEEK = 7;

    /** ครบช่วง 7 วันแรกหรือเบิกครบ 7 ครั้งในช่วงนั้น → ใช้ระดับ «ยังไม่ถึง 2 เดือน» */
    private const NEW_PHASE_MAX_WITHDRAWALS = 7;

    /** รปภ. ยังไม่ถึง 2 เดือน — 1,000 ต่อสัปดาห์ (จันทร์ 500 / พฤหัส 500 · เบิกล่วงหน้า 2 วันได้) */
    private const UNDER_WEEKLY_CAP = 1000.0;

    /** รอบจ่ายจันทร์หรือพฤหัสบดี (รวมเบิกล่วงหน้าเสาร์–อาทิตย์ / อังคาร–พุธ) */
    private const UNDER_PERIOD_CAP = 500.0;

    /** รปภ. 2 เดือนขึ้นไป — 1000 ต่อสัปดาห์ วันที่ 7 และ 22 (เบิกล่วงหน้าได้ 1–2 วัน) */
    private const OVER_WEEKLY_CAP = 1000.0;

    /** พนักงานออฟฟิต — จันทร์ละ 2000 ไม่เกิน 4 ครั้งต่อเดือน */
    private const OFFICE_WITHDRAW_FIXED_AMOUNT = 2000.0;

    private const OFFICE_MAX_WITHDRAWALS_PER_MONTH = 4;

    public const FILTER_RESERVE_GENERAL = 'reserve_general';

    public const FILTER_RESERVE_FUEL = 'reserve_fuel';

    private const WITHDRAW_INDEX_TYPES = [
        WithdrawMoney::TYPE_NORMAL,
        WithdrawMoney::TYPE_CASH,
        WithdrawMoney::TYPE_NON_SECURITY_GUARD,
        WithdrawMoney::TYPE_RENT_WITHDRAW,
        WithdrawMoney::TYPE_MTS_SALARY,
        WithdrawMoney::TYPE_FUEL_WITHDRAW,
    ];

    public function __construct(
        protected WithdrawMoneyRepository $repository,
        protected ExpenseRepository $expenseRepository,
        protected PatrolWorkService $patrolWorkService,
        protected ReserveMoneyService $reserveMoneyService
    ) {
    }

    /**
     * ตัวเลือก tier สำหรับเบิกเงิน (normal รปภ.) — label แสดงในแอป/API
     *
     * @return list<array{tier: string, label: string}>
     */
    public static function normalWithdrawTierOptions(): array
    {
        return [
            ['tier' => self::TIER_NEW, 'label' => 'พนักงานใหม่ (สูงสุด 200 บาท/วัน · 7 ครั้ง/สัปดาห์ · ช่วง 7 วันแรก)'],
            ['tier' => self::TIER_UNDER_2_MONTHS, 'label' => 'เข้างานยังไม่ถึง 2 เดือน (1,000 บาท/สัปดาห์ · จันทร์/พฤหัสบดี ครั้งละ 500 · เบิกล่วงหน้าได้)'],
            ['tier' => self::TIER_OVER_2_MONTHS, 'label' => 'เข้างาน 2 เดือนขึ้นไป (1,000 บาท/สัปดาห์ · วันที่ 7 และ 22)'],
        ];
    }

    /**
     * จำนวนเงินเริ่มต้นสำหรับฟอร์มเบิก (เติมอัตโนมัติ) — เพดาต่อครั้งตามระดับ (รปภ. normal) หรือยอดคงที่พนักงานออฟฟิต
     */
    public function getSuggestedAmountForWithdrawal(string $withdrawalType, ?string $tier): ?float
    {
        $type = trim($withdrawalType);
        if ($type === WithdrawMoney::TYPE_NON_SECURITY_GUARD) {
            return self::OFFICE_WITHDRAW_FIXED_AMOUNT;
        }
        if ($type !== WithdrawMoney::TYPE_NORMAL) {
            return null;
        }
        $t = $tier !== null ? trim((string) $tier) : '';

        return match ($t) {
            self::TIER_NEW => self::NEW_DAILY_CAP,
            self::TIER_UNDER_2_MONTHS => self::UNDER_PERIOD_CAP,
            self::TIER_OVER_2_MONTHS => self::OVER_WEEKLY_CAP,
            default => null,
        };
    }

    /**
     * @throws InvalidArgumentException
     */
    private function assertValidNormalWithdrawTier(?string $tier): string
    {
        $t = $tier !== null ? trim($tier) : '';
        $valid = [self::TIER_NEW, self::TIER_UNDER_2_MONTHS, self::TIER_OVER_2_MONTHS];
        if (! in_array($t, $valid, true)) {
            throw new InvalidArgumentException('กรุณาเลือกระดับพนักงาน');
        }

        return $t;
    }

    /**
     * เบิกเงิน (normal รปภ.): ตรวจช่วงวันเริ่มงานและระดับที่ควรใช้
     *
     * @return array{eligible: bool, tier: string|null, amount: float, message: string, expected_tier?: string|null}
     */
    public function checkEligibility(int $guardId, ?string $requestDate = null, ?string $_chosenTier = null): array
    {
        $user = User::with('guards')->find($guardId);
        if (! $user) {
            return [
                'eligible' => false,
                'tier' => null,
                'amount' => 0,
                'message' => 'ไม่พบข้อมูลผู้ใช้',
                'expected_tier' => null,
            ];
        }

        if (! $this->qualifiesForGuardWithdrawTenancy($user)) {
            return [
                'eligible' => false,
                'tier' => null,
                'amount' => 0,
                'message' => 'ประเภทเบิกเงินนี้ใช้ได้เฉพาะผู้มีโปรไฟล์และวันเริ่มงานของ รปภ. ในระบบ',
                'expected_tier' => null,
            ];
        }

        $joinDate = $this->resolveGuardJoinDate($user);
        if ($joinDate === null) {
            return [
                'eligible' => false,
                'tier' => null,
                'amount' => 0,
                'message' => 'ไม่มีวันที่เริ่มงานในระบบ (กรุณาบันทึกวันที่เข้าร่วมในโปรไฟล์ รปภ.)',
                'expected_tier' => null,
            ];
        }

        $requestDay = $requestDate
            ? Carbon::parse($requestDate)->startOfDay()
            : Carbon::today()->startOfDay();

        $scheduled = $this->resolveScheduledDateForNormalEligibility($requestDay->copy(), $joinDate->copy());
        $expected = $this->determineExpectedNormalTier($guardId, $scheduled, $joinDate);

        return [
            'eligible' => true,
            'tier' => $expected,
            'amount' => 0,
            'message' => '',
            'expected_tier' => $expected,
        ];
    }

    /**
     * เบิกเงิน ยกเว้น security guard (พนักงานออฟฟิต): จันทร์ละ 2000 — ตรวจประเภทผู้ใช้และโควต้าเบื้องต้น
     *
     * @return array{eligible: bool, tier: string|null, amount: float, message: string}
     */
    public function checkNonSecurityGuardEligibility(int $userId, ?string $requestDate = null): array
    {
        $user = User::find($userId);
        if (! $user) {
            return [
                'eligible' => false,
                'tier' => null,
                'amount' => 0,
                'message' => 'ไม่พบข้อมูลผู้ใช้',
            ];
        }
        if (in_array($user->type ?? '', ['security guard', 'security_guard', 'client'], true)) {
            return [
                'eligible' => false,
                'tier' => null,
                'amount' => 0,
                'message' => 'ประเภทนี้ใช้ได้เฉพาะผู้ใช้ (ไม่รวม security guard และลูกค้า)',
            ];
        }

        $day = $requestDate
            ? Carbon::parse($requestDate)->startOfDay()
            : Carbon::today()->startOfDay();

        try {
            $scheduled = $this->normalizeOfficeScheduledDate($day);
        } catch (InvalidArgumentException $e) {
            return [
                'eligible' => false,
                'tier' => 'non_security_guard',
                'amount' => self::OFFICE_WITHDRAW_FIXED_AMOUNT,
                'message' => $e->getMessage(),
            ];
        }

        $officeMax = $this->maxWithdrawals('withdraw_office_monthly_max', self::OFFICE_MAX_WITHDRAWALS_PER_MONTH, (int) ($user->parent_id ?? 0));
        $used = $this->repository->countNonSecurityGuardWithdrawalsInCalendarMonth($userId, $scheduled);
        if ($used >= $officeMax) {
            return [
                'eligible' => false,
                'tier' => 'non_security_guard',
                'amount' => self::OFFICE_WITHDRAW_FIXED_AMOUNT,
                'message' => 'ครบจำนวนครั้งเบิกต่อเดือนแล้ว (สูงสุด ' . $officeMax . ' ครั้ง)',
            ];
        }

        return [
            'eligible' => true,
            'tier' => 'non_security_guard',
            'amount' => self::OFFICE_WITHDRAW_FIXED_AMOUNT,
            'message' => '',
        ];
    }

    /**
     * วันที่เลือกได้บนฟอร์มเว็บ — null = ใช้ปฏิทินอิสระแต่ไม่เก่ากว่าวันนี้ (เบิกเงินสด ฯลฯ)
     *
     * @return list<string>|null
     */
    public function getSelectableWithdrawDatesForWebUi(int $guardUserId, string $withdrawalType, ?string $tier = null, ?Carbon $today = null): ?array
    {
        $today = ($today ?: Carbon::today())->startOfDay();

        $freePickTypes = [
            WithdrawMoney::TYPE_CASH,
            WithdrawMoney::TYPE_RENT_WITHDRAW,
            WithdrawMoney::TYPE_MTS_SALARY,
            WithdrawMoney::TYPE_FUEL_WITHDRAW,
        ];
        if (in_array($withdrawalType, $freePickTypes, true)) {
            return null;
        }

        if ($withdrawalType === WithdrawMoney::TYPE_NON_SECURITY_GUARD) {
            return $this->buildOfficeSelectableDates($today);
        }

        if ($withdrawalType !== WithdrawMoney::TYPE_NORMAL) {
            return null;
        }

        $tierValue = $tier !== null ? trim((string) $tier) : '';
        if (! in_array($tierValue, [self::TIER_NEW, self::TIER_UNDER_2_MONTHS, self::TIER_OVER_2_MONTHS], true)) {
            return [];
        }

        $user = User::with('guards')->find($guardUserId);
        $joinDate = $user ? $this->resolveGuardJoinDate($user) : null;
        if ($joinDate === null) {
            return [];
        }

        return match ($tierValue) {
            self::TIER_NEW => $this->buildNewTierSelectableDates($joinDate, $today),
            self::TIER_UNDER_2_MONTHS => $this->filterWithdrawDatesMatchingExpectedTier(
                $guardUserId,
                $joinDate,
                $this->buildUnderTierSelectableDates($joinDate, $today),
                self::TIER_UNDER_2_MONTHS
            ),
            self::TIER_OVER_2_MONTHS => $this->buildOverTierSelectableDates($joinDate, $today),
            default => [],
        };
    }

    /**
     * @throws InvalidArgumentException
     */
    public function assertWithdrawDateAllowedForRequest(int $guardUserId, string $withdrawalType, ?string $tier, string $withdrawDateYmd): void
    {
        $picked = Carbon::parse($withdrawDateYmd)->startOfDay();
        $today = Carbon::today()->startOfDay();
        if ($picked->lt($today)) {
            throw new InvalidArgumentException('ไม่สามารถเลือกวันที่ย้อนหลังได้');
        }

        $allowed = $this->getSelectableWithdrawDatesForWebUi($guardUserId, $withdrawalType, $tier, $today);
        if ($allowed === null) {
            return;
        }
        if ($allowed === []) {
            throw new InvalidArgumentException('ไม่มีวันที่ให้เลือกตามเงื่อนไข — ตรวจสอบวันเริ่มงานและระดับพนักงาน');
        }
        if (! in_array($picked->format('Y-m-d'), $allowed, true)) {
            throw new InvalidArgumentException('กรุณาเลือกเฉพาะวันที่กำหนดในรายการ');
        }
    }

    /**
     * สาเหตุที่เบิกแบบ normal ยังคำนวณวันที่/แนะนำระดับไม่ได้ (เช่น ยังไม่บันทึกวันเข้างาน)
     */
    public function normalWithdrawEligibilityHintForGuard(int $guardUserId): ?string
    {
        $user = User::with('guards')->find($guardUserId);
        if ($user === null) {
            return null;
        }
        if (! $this->qualifiesForGuardWithdrawTenancy($user)) {
            return 'ยังไม่มีข้อมูลโปรไฟล์รปภ. หรือวันเข้างานในระบบ — ให้บันทึกวันเข้างานในโปรไฟล์รปภ. ก่อน';
        }
        if ($this->resolveGuardJoinDate($user) === null) {
            if ($this->isPatrolTypeUser($user)) {
                return 'ไม่พบวันที่สร้างบัญชีผู้ใช้ (ใช้แทนวันเริ่มงานสำหรับ Patrol) — ติดต่อผู้ดูแลระบบ';
            }

            return 'ไม่มีวันเข้างานในระบบ — ให้บันทึกวันเข้างานในโปรไฟล์รปภ. ก่อน จึงจะคำนวณระดับและวันที่เบิกได้';
        }

        return null;
    }

    /**
     * แนะนำระดับพนักงาน (เบิกแบบ normal รปภ.) จากวันเริ่มงานและประวัติ — อ้างอิงวันนี้เป็นวันเบิก
     */
    public function suggestNormalTierForGuard(int $guardUserId): ?string
    {
        $user = User::with('guards')->find($guardUserId);
        if (! $user) {
            return null;
        }
        if (! $this->qualifiesForGuardWithdrawTenancy($user)) {
            return null;
        }
        $joinDate = $this->resolveGuardJoinDate($user);
        if ($joinDate === null) {
            return null;
        }

        $today = Carbon::today()->startOfDay();
        $ref = $today->copy();
        if ($ref->lt($joinDate->copy()->startOfDay())) {
            $ref = $joinDate->copy()->startOfDay();
        }

        $scheduled = $this->resolveScheduledDateForNormalEligibility($ref->copy(), $joinDate->copy());

        return $this->determineExpectedNormalTier($guardUserId, $scheduled, $joinDate);
    }

    /**
     * สร้างคำขอเบิกเงินประเภท «ยกเว้น security guard»
     *
     * @throws InvalidArgumentException
     */
    public function createNonSecurityGuardWithdrawRequest(int $userId, int $parentId, ?string $requestDate = null, ?string $notes = null, float $amount = 0)
    {
        $user = User::find($userId);
        if (! $user || (int) $user->parent_id !== (int) $parentId) {
            throw new InvalidArgumentException('ไม่พบข้อมูลพนักงานหรือไม่พบสิทธิ์');
        }
        if (in_array($user->type ?? '', ['security guard', 'security_guard', 'client'], true)) {
            throw new InvalidArgumentException('ประเภทนี้ใช้ได้เฉพาะผู้ใช้ (ไม่รวม security guard และลูกค้า)');
        }

        if (abs($amount - self::OFFICE_WITHDRAW_FIXED_AMOUNT) > 0.009) {
            throw new InvalidArgumentException('พนักงานออฟฟิตเบิกได้ครั้งละ ' . self::OFFICE_WITHDRAW_FIXED_AMOUNT . ' บาท');
        }

        $inputDate = Carbon::parse($requestDate ?: Carbon::today()->format('Y-m-d'))->startOfDay();
        $scheduled = $this->normalizeOfficeScheduledDate($inputDate);

        $officeMax = $this->maxWithdrawals('withdraw_office_monthly_max', self::OFFICE_MAX_WITHDRAWALS_PER_MONTH, $parentId);
        if ($this->repository->countNonSecurityGuardWithdrawalsInCalendarMonth($userId, $scheduled) >= $officeMax) {
            throw new InvalidArgumentException('เบิกได้ไม่เกิน ' . $officeMax . ' ครั้งต่อเดือน');
        }

        $dateStr = $scheduled->format('Y-m-d');
        if ($this->repository->hasWithdrawOnDateForWithdrawalType($userId, $dateStr, WithdrawMoney::TYPE_NON_SECURITY_GUARD)) {
            throw new InvalidArgumentException('มีรายการเบิกในวันจ่ายที่กำหนดแล้ว (ตามปฏิทิน)');
        }

        return $this->repository->create([
            'guard_id' => $userId,
            'withdrawal_type' => WithdrawMoney::TYPE_NON_SECURITY_GUARD,
            'amount' => self::OFFICE_WITHDRAW_FIXED_AMOUNT,
            'withdraw_date' => $dateStr,
            'tier' => 'non_security_guard',
            'parent_id' => $parentId,
            'status' => 'Pending',
            'notes' => $notes,
        ]);
    }

    /**
     * สร้างคำขอเบิกเงิน (รปภ. — ตามระดับและโควต้า)
     *
     * @param int $guardId
     * @param int $parentId
     * @param string|null $requestDate Y-m-d
     * @param string|null $notes
     * @return \App\Models\WithdrawMoney
     * @throws InvalidArgumentException
     */
    public function createWithdrawRequest(int $guardId, int $parentId, ?string $requestDate = null, ?string $notes = null, float $amount = 0, ?string $tier = null)
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินต้องมากกว่า 0');
        }

        $tierValue = $this->assertValidNormalWithdrawTier($tier);

        $user = User::with('guards')->find($guardId);
        if (! $user || (int) $user->parent_id !== (int) $parentId) {
            throw new InvalidArgumentException('ไม่พบข้อมูลพนักงานหรือไม่พบสิทธิ์');
        }
        if (! $this->qualifiesForGuardWithdrawTenancy($user)) {
            throw new InvalidArgumentException('ประเภทเบิกเงินนี้ใช้ได้เฉพาะผู้มีโปรไฟล์และวันเริ่มงานของ รปภ. ในระบบ');
        }

        $joinDate = $this->resolveGuardJoinDate($user);
        if ($joinDate === null) {
            throw new InvalidArgumentException('ไม่มีวันที่เริ่มงานในระบบ (กรุณาบันทึกวันที่เข้าร่วมในโปรไฟล์ รปภ.)');
        }

        $inputDate = Carbon::parse($requestDate ?: Carbon::today()->format('Y-m-d'))->startOfDay();

        if ($inputDate->lt($joinDate->copy()->startOfDay())) {
            throw new InvalidArgumentException('วันที่เบิกต้องไม่ก่อนวันเริ่มงาน');
        }

        $scheduledForTier = $this->resolveScheduledDateForNormalEligibility($inputDate->copy(), $joinDate->copy());
        $expectedTier = $this->determineExpectedNormalTier($guardId, $scheduledForTier, $joinDate);

        if ($tierValue !== $expectedTier) {
            throw new InvalidArgumentException($this->tierMismatchMessage($expectedTier));
        }

        $storedDate = match ($tierValue) {
            self::TIER_OVER_2_MONTHS => $this->normalizeOverTwoMonthsScheduledDate($inputDate->copy()),
            self::TIER_UNDER_2_MONTHS => $this->normalizeUnderTwoMonthsScheduledDate($inputDate->copy()),
            default => $inputDate->copy(),
        };

        $this->validateNormalWithdrawRules($guardId, $storedDate, $amount, $tierValue);

        return $this->repository->create([
            'guard_id' => $guardId,
            'withdrawal_type' => WithdrawMoney::TYPE_NORMAL,
            'amount' => $amount,
            'withdraw_date' => $storedDate->format('Y-m-d'),
            'tier' => $tierValue,
            'parent_id' => $parentId,
            'status' => 'Pending',
            'notes' => $notes,
        ]);
    }

    /**
     * สร้างคำขอเบิกเงินสด (ไม่มีเงื่อนไข tier ผู้ใช้กรอกจำนวนเงินเอง)
     */
    public function createCashWithdrawRequest(int $guardId, int $parentId, float $amount, ?string $requestDate = null, ?string $notes = null)
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินต้องมากกว่า 0');
        }

        $date = $requestDate ?: Carbon::today()->format('Y-m-d');

        return $this->repository->create([
            'guard_id' => $guardId,
            'withdrawal_type' => 'cash',
            'amount' => $amount,
            'withdraw_date' => $date,
            'tier' => null,
            'parent_id' => $parentId,
            'status' => 'Pending',
            'notes' => $notes,
        ]);
    }

    /**
     * เบิกค่าห้องเช่า (รูปแบบเดียวกับเบิกเงินสด — ไม่มี tier · ต้องแนบหลักฐาน)
     */
    public function createRentWithdrawRequest(
        int $guardId,
        int $parentId,
        float $amount,
        ?string $requestDate = null,
        ?string $notes = null,
        ?string $requestAttachment = null,
        ?string $requestAttachmentOriginal = null
    ) {
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินต้องมากกว่า 0');
        }
        if ($requestAttachment === null || $requestAttachment === '') {
            throw new InvalidArgumentException('กรุณาแนบหลักฐานการขอเบิกค่าห้องเช่า');
        }

        $date = $requestDate ?: Carbon::today()->format('Y-m-d');

        return $this->repository->create([
            'guard_id' => $guardId,
            'withdrawal_type' => WithdrawMoney::TYPE_RENT_WITHDRAW,
            'amount' => $amount,
            'withdraw_date' => $date,
            'tier' => null,
            'parent_id' => $parentId,
            'status' => 'Pending',
            'notes' => $notes,
            'request_attachment' => $requestAttachment,
            'request_attachment_original' => $requestAttachmentOriginal,
        ]);
    }

    /**
     * @return array{request_attachment: string, request_attachment_original: string}
     */
    public function storeRentWithdrawRequestAttachment(UploadedFile $file): array
    {
        return $this->storeRequestAttachment($file, 'rent');
    }

    /**
     * @return array{request_attachment: string, request_attachment_original: string}
     */
    public function storeRequestAttachment(UploadedFile $file, string $prefix): array
    {
        $ext = $file->getClientOriginalExtension();
        $name = $prefix . '-' . \Str::uuid() . '.' . $ext;
        $file->storeAs(self::REQUEST_ATTACHMENT_UPLOAD_PATH, $name, 'public');

        return [
            'request_attachment' => $name,
            'request_attachment_original' => $file->getClientOriginalName(),
        ];
    }

    public function requestAttachmentUrl(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }

        return asset('storage/' . self::REQUEST_ATTACHMENT_UPLOAD_PATH . '/' . $filename);
    }

    /**
     * @return array{request_attachment_url: ?string, request_attachment_name: ?string}
     */
    public function formatRequestAttachmentForApi(WithdrawMoney $withdrawal): array
    {
        if (! in_array($withdrawal->withdrawal_type ?? '', [
            WithdrawMoney::TYPE_RENT_WITHDRAW,
            WithdrawMoney::TYPE_FUEL_WITHDRAW,
        ], true)) {
            return [
                'request_attachment_url' => null,
                'request_attachment_name' => null,
            ];
        }

        return [
            'request_attachment_url' => $this->requestAttachmentUrl($withdrawal->request_attachment),
            'request_attachment_name' => $withdrawal->request_attachment_original
                ?? $withdrawal->request_attachment,
        ];
    }

    public function deleteRequestAttachmentFile(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        $path = self::REQUEST_ATTACHMENT_UPLOAD_PATH . '/' . $filename;
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * เงินเบิกเงินเดือน มทส.
     */
    public function createMtsSalaryWithdrawRequest(int $guardId, int $parentId, float $amount, ?string $requestDate = null, ?string $notes = null)
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินต้องมากกว่า 0');
        }

        $date = $requestDate ?: Carbon::today()->format('Y-m-d');

        return $this->repository->create([
            'guard_id' => $guardId,
            'withdrawal_type' => WithdrawMoney::TYPE_MTS_SALARY,
            'amount' => $amount,
            'withdraw_date' => $date,
            'tier' => null,
            'parent_id' => $parentId,
            'status' => 'Pending',
            'notes' => $notes,
        ]);
    }

    /**
     * เบิกค่าน้ำมัน
     */
    public function createFuelWithdrawRequest(
        int $guardId,
        int $parentId,
        float $amount,
        ?string $requestDate = null,
        ?string $notes = null,
        ?string $requestAttachment = null,
        ?string $requestAttachmentOriginal = null
    ) {
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินต้องมากกว่า 0');
        }
        if ($requestAttachment === null || $requestAttachment === '') {
            throw new InvalidArgumentException('กรุณาแนบหลักฐานการขอเบิกค่าน้ำมัน');
        }

        $date = $requestDate ?: Carbon::today()->format('Y-m-d');

        return $this->repository->create([
            'guard_id' => $guardId,
            'withdrawal_type' => WithdrawMoney::TYPE_FUEL_WITHDRAW,
            'amount' => $amount,
            'withdraw_date' => $date,
            'tier' => null,
            'parent_id' => $parentId,
            'status' => 'Pending',
            'notes' => $notes,
            'request_attachment' => $requestAttachment,
            'request_attachment_original' => $requestAttachmentOriginal,
        ]);
    }

    /**
     * ดึงข้อมูลสำหรับแสดงในฟอร์ม — รปภ. + ผู้ใช้บทบาท Patrol + users.type Patrol
     *
     * @return \Illuminate\Support\Collection<string, string>
     */
    public function getGuardsForSelect(int $parentId)
    {
        $byId = [];

        foreach (
            User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'security guard')
                ->whereHas('guards')
                ->with('guards:id,user_id,guard_id')
                ->orderBy('name')
                ->get(['id', 'name']) as $u
        ) {
            $label = (string) $u->name;
            $employeeCode = $u->guards?->guard_id;
            if ($employeeCode !== null && $employeeCode !== '') {
                $label .= ' ('.formatGuardNumber($employeeCode).')';
            }
            $byId[(int) $u->id] = $label;
        }

        foreach ($this->patrolWorkService->patrolRoleUsersForParent($parentId) as $u) {
            $id = (int) $u->id;
            if (! isset($byId[$id])) {
                $byId[$id] = (string) $u->name;
            }
        }

        foreach (
            User::query()
                ->where('parent_id', $parentId)
                ->whereRaw('LOWER(TRIM(type)) = ?', ['patrol'])
                ->orderBy('name')
                ->get(['id', 'name']) as $u
        ) {
            $id = (int) $u->id;
            if (! isset($byId[$id])) {
                $byId[$id] = (string) $u->name;
            }
        }

        return collect($byId)
            ->sortBy(fn ($name) => mb_strtolower((string) $name))
            ->prepend(__('Select Guard'), '');
    }

    /**
     * ผู้ใช้ภายใต้ tenant สำหรับประเภทเบิกเงินยกเว้น รปภ. (เฉพาะผู้ใช้ — ไม่รวมลูกค้า / รปภ. ตามหน้า users)
     */
    public function getNonSecurityGuardStaffForSelect(int $parentId)
    {
        return User::where('parent_id', $parentId)
            ->whereNotIn('type', ['client', 'security guard', 'security_guard'])
            ->orderBy('name')
            ->pluck('name', 'id')
            ->prepend(__('Select employee'), '');
    }

    /**
     * ดึงรายการเบิกเงินสำหรับหน้า index
     */
    public function getWithdrawalsForIndex(
        int $parentId,
        $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null
    ) {
        return $this->repository->getByParentId($parentId, $guardId, $status, $withdrawalType, $startDate, $endDate);
    }

    /**
     * ยอดรวมจำนวนเงิน ตามตัวกรองเดียวกับรายการ index
     *
     * @param int|string|null $guardId
     */
    public function sumAmountForIndex(
        int $parentId,
        $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): float {
        return $this->repository->sumAmountForIndexList(
            $parentId,
            $guardId,
            $status,
            $withdrawalType,
            $startDate,
            $endDate
        );
    }

    /**
     * ดึงรายการเบิกเงินสำหรับออกรายงาน
     */
    public function getForReport(int $parentId, ?int $guardId = null, ?string $status = null, ?string $startDate = null, ?string $endDate = null, ?string $tier = null, ?string $withdrawalType = null)
    {
        return $this->repository->getForReport($parentId, $guardId, $status, $startDate, $endDate, $tier, $withdrawalType);
    }

    /**
     * ค้นหาตาม ID
     */
    public function findById(int $id, int $parentId)
    {
        return $this->repository->findById($id, $parentId);
    }

    /**
     * อัปเดตสถานะ (Approved/Rejected/Pending→…)
     * - เปลี่ยนเป็นอนุมัติ: บวก expense ตามวันเบิก
     * - เลิกอนุมัติ (อนุมัติ→ไม่อนุมัติ): หัก expense ตามวันเบิก
     */
    public function updateStatus(int $id, int $parentId, string $status, ?int $actorId = null): void
    {
        $withdrawal = $this->repository->findById($id, $parentId);
        if (!$withdrawal) {
            throw new InvalidArgumentException('ไม่พบข้อมูล');
        }

        $oldStatus = (string) ($withdrawal->status ?? '');
        $newStatus = (string) $status;
        if ($oldStatus === $newStatus) {
            return;
        }

        if (! in_array($newStatus, ['Approved', 'Rejected', 'Pending'], true)) {
            throw new InvalidArgumentException(__('สถานะไม่ถูกต้อง'));
        }

        // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง (ตารางนี้ไม่มี created_by ใช้ guard_id ผู้ขอเบิก)
        $actorId = $actorId ?? (int) \Auth::id();
        if ($newStatus === 'Approved' && $actorId > 0 && (int) $withdrawal->guard_id === $actorId) {
            throw new InvalidArgumentException('ไม่สามารถอนุมัติรายการเบิกเงินของตนเองได้');
        }

        $date = $withdrawal->withdraw_date ? Carbon::parse($withdrawal->withdraw_date)->format('Y-m-d') : null;
        $amount = (float) $withdrawal->amount;
        $title = ExpenseRepository::expenseTitleForWithdrawalType($withdrawal->withdrawal_type);

        if ($oldStatus === 'Approved' && $newStatus !== 'Approved' && $date !== null) {
            $this->expenseRepository->subtractExpenseByTitle($parentId, $date, $amount, $title);
        }

        $withdrawal->status = $newStatus;
        $withdrawal->save();

        if ($newStatus === 'Approved' && $oldStatus !== 'Approved' && $date !== null) {
            $this->expenseRepository->updateOrCreateExpenseByTitle(
                $parentId,
                $date,
                $amount,
                $title
            );
        }
    }

    /**
     * อัปเดตสถานะหลายรายการ (เฉพาะรายการที่ยังเป็น Pending)
     *
     * @param  list<int>  $ids
     */
    public function bulkUpdateStatus(array $ids, int $parentId, string $status): int
    {
        $processed = 0;
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $withdrawal = $this->repository->findById($id, $parentId);
            if (! $withdrawal || $withdrawal->status !== 'Pending') {
                continue;
            }
            try {
                $this->updateStatus($id, $parentId, $status);
                $processed++;
            } catch (InvalidArgumentException $e) {
                // TOR SYS-02: ข้ามรายการที่ผู้จัดทำอนุมัติเอง
                continue;
            }
        }

        return $processed;
    }

    /**
     * แก้ไขข้อมูลคำขอเบิก (ยอด/วันที่/หมายเหตุ/ระดับ) — ถ้าสถานะอนุมัติแล้ว ปรับ expense ตามยอดและวันเดิม→ใหม่
     */
    public function updateWithdrawFromAdmin(
        int $id,
        int $parentId,
        string $withdrawDate,
        float $amount,
        ?string $tier,
        ?string $notes
    ): void {
        $withdrawal = $this->repository->findById($id, $parentId);
        if (! $withdrawal) {
            throw new InvalidArgumentException('ไม่พบข้อมูล');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('จำนวนเงินต้องมากกว่า 0'));
        }

        $oldStatus = (string) ($withdrawal->status ?? '');
        $oldDate = $withdrawal->withdraw_date
            ? Carbon::parse($withdrawal->withdraw_date)->format('Y-m-d')
            : null;
        $oldAmount = (float) $withdrawal->amount;
        $title = ExpenseRepository::expenseTitleForWithdrawalType($withdrawal->withdrawal_type);

        if ($oldStatus === 'Approved' && $oldDate !== null) {
            $this->expenseRepository->subtractExpenseByTitle($parentId, $oldDate, $oldAmount, $title);
        }

        $withdrawal->withdraw_date = Carbon::parse($withdrawDate)->format('Y-m-d');
        $withdrawal->amount = $amount;
        if (($withdrawal->withdrawal_type ?? WithdrawMoney::TYPE_NORMAL) === WithdrawMoney::TYPE_NORMAL && $tier !== null && $tier !== '') {
            $withdrawal->tier = $tier;
        }
        $withdrawal->notes = $notes;
        $withdrawal->save();

        $newDate = $withdrawal->withdraw_date
            ? Carbon::parse($withdrawal->withdraw_date)->format('Y-m-d')
            : null;
        if ($oldStatus === 'Approved' && $newDate !== null) {
            $this->expenseRepository->updateOrCreateExpenseByTitle(
                $parentId,
                $newDate,
                (float) $withdrawal->amount,
                $title
            );
        }
    }

    /**
     * ยกเลิกเอกสารเบิก (soft delete พร้อมบันทึกเหตุผล) —
     * ถ้าอนุมัติแล้วจะหักยอดจาก expense หมวด «เบิกเงิน» ตามวันเดิม
     */
    public function deleteWithdraw(int $id, int $parentId, string $reason, int $userId): void
    {
        $withdrawal = $this->repository->findById($id, $parentId);
        if (! $withdrawal) {
            throw new InvalidArgumentException('ไม่พบข้อมูล');
        }

        if ($withdrawal->status === 'Approved') {
            $date = $withdrawal->withdraw_date ? Carbon::parse($withdrawal->withdraw_date)->format('Y-m-d') : null;
            if ($date) {
                $title = ExpenseRepository::expenseTitleForWithdrawalType($withdrawal->withdrawal_type);
                $this->expenseRepository->subtractExpenseByTitle(
                    $parentId,
                    $date,
                    (float) $withdrawal->amount,
                    $title
                );
            }
        }

        // ยกเลิกแบบ soft delete — คงไฟล์แนบไว้เพื่อให้กู้คืนได้
        $withdrawal->void($reason, $userId);
    }

    /**
     * ข้อมูลแยกชีตตาม withdrawal_type สำหรับส่งออก Excel หน้ารายการ
     *
     * @return array<string, Collection>
     */
    public function getIndexExportSheetsData(
        int $parentId,
        ?int $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $items = $this->repository->getByParentId($parentId, $guardId, $status, $withdrawalType, $startDate, $endDate);
        $grouped = $items->groupBy(function (WithdrawMoney $item) {
            return match ($item->withdrawal_type ?? WithdrawMoney::TYPE_NORMAL) {
                WithdrawMoney::TYPE_CASH => WithdrawMoney::TYPE_CASH,
                WithdrawMoney::TYPE_NON_SECURITY_GUARD => WithdrawMoney::TYPE_NON_SECURITY_GUARD,
                WithdrawMoney::TYPE_RENT_WITHDRAW => WithdrawMoney::TYPE_RENT_WITHDRAW,
                WithdrawMoney::TYPE_MTS_SALARY => WithdrawMoney::TYPE_MTS_SALARY,
                WithdrawMoney::TYPE_FUEL_WITHDRAW => WithdrawMoney::TYPE_FUEL_WITHDRAW,
                default => WithdrawMoney::TYPE_NORMAL,
            };
        });

        return [
            WithdrawMoney::TYPE_CASH => $this->buildIndexExportRowsWithTotal($grouped->get(WithdrawMoney::TYPE_CASH, collect())),
            WithdrawMoney::TYPE_NORMAL => $this->buildIndexExportRowsWithTotal($grouped->get(WithdrawMoney::TYPE_NORMAL, collect())),
            WithdrawMoney::TYPE_NON_SECURITY_GUARD => $this->buildIndexExportRowsWithTotal($grouped->get(WithdrawMoney::TYPE_NON_SECURITY_GUARD, collect())),
            WithdrawMoney::TYPE_RENT_WITHDRAW => $this->buildIndexExportRowsWithTotal($grouped->get(WithdrawMoney::TYPE_RENT_WITHDRAW, collect())),
            WithdrawMoney::TYPE_MTS_SALARY => $this->buildIndexExportRowsWithTotal($grouped->get(WithdrawMoney::TYPE_MTS_SALARY, collect())),
            WithdrawMoney::TYPE_FUEL_WITHDRAW => $this->buildIndexExportRowsWithTotal($grouped->get(WithdrawMoney::TYPE_FUEL_WITHDRAW, collect())),
        ];
    }

    /**
     * ข้อมูลแยกชีตตาม withdrawal_type สำหรับส่งออก Excel ใบสรุปรายงาน (แต่ละชีตมีแถวรวมท้ายชีต)
     *
     * @return array<string, Collection>
     */
    public function getReportExportSheetsData(
        int $parentId,
        ?int $guardId = null,
        ?string $status = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $tier = null
    ): array {
        return [
            WithdrawMoney::TYPE_CASH => $this->buildReportExportRowsForItems(
                $this->repository->getForReport($parentId, $guardId, $status, $startDate, $endDate, $tier, WithdrawMoney::TYPE_CASH)
            ),
            WithdrawMoney::TYPE_NORMAL => $this->buildReportExportRowsForItems(
                $this->repository->getForReport($parentId, $guardId, $status, $startDate, $endDate, $tier, WithdrawMoney::TYPE_NORMAL)
            ),
            WithdrawMoney::TYPE_NON_SECURITY_GUARD => $this->buildReportExportRowsForItems(
                $this->repository->getForReport($parentId, $guardId, $status, $startDate, $endDate, $tier, WithdrawMoney::TYPE_NON_SECURITY_GUARD)
            ),
            WithdrawMoney::TYPE_RENT_WITHDRAW => $this->buildReportExportRowsForItems(
                $this->repository->getForReport($parentId, $guardId, $status, $startDate, $endDate, $tier, WithdrawMoney::TYPE_RENT_WITHDRAW)
            ),
            WithdrawMoney::TYPE_MTS_SALARY => $this->buildReportExportRowsForItems(
                $this->repository->getForReport($parentId, $guardId, $status, $startDate, $endDate, $tier, WithdrawMoney::TYPE_MTS_SALARY)
            ),
            WithdrawMoney::TYPE_FUEL_WITHDRAW => $this->buildReportExportRowsForItems(
                $this->repository->getForReport($parentId, $guardId, $status, $startDate, $endDate, $tier, WithdrawMoney::TYPE_FUEL_WITHDRAW)
            ),
        ];
    }

    /**
     * ชื่อธนาคาร / เลขบัญชีสำหรับส่งออก Excel
     * - รปภ.: จาก guards
     * - พนักงานออฟฟิต (non_security_guard): เลขบัญชีจาก users ก่อน ชื่อธนาคารจาก guards ที่ผูก user (ถ้ามี)
     *
     * @return array{name: string, account: string}
     */
    private function bankFieldsForWithdrawExport(WithdrawMoney $item): array
    {
        $user = $item->userData;
        $guard = optional($user)->guards;
        $type = $item->withdrawal_type ?? WithdrawMoney::TYPE_NORMAL;
        $preferUserAccount = $type === WithdrawMoney::TYPE_NON_SECURITY_GUARD;

        $bankName = trim((string) ($guard->bank_name ?? ''));

        if ($preferUserAccount) {
            $rawAccount = trim((string) ($user->bank_account_number ?? ''));
            if ($rawAccount === '') {
                $rawAccount = trim((string) ($guard->bank_account_number ?? ''));
            }
        } else {
            $rawAccount = trim((string) ($guard->bank_account_number ?? ''));
            if ($rawAccount === '' && $user !== null) {
                $rawAccount = trim((string) ($user->bank_account_number ?? ''));
            }
        }

        $bankAccount = formatBankAccountNumber($rawAccount);

        return [
            'name' => $bankName !== '' ? $bankName : '-',
            'account' => $bankAccount !== '-' ? $bankAccount : '-',
        ];
    }

    private function mapIndexExportRow(WithdrawMoney $item): array
    {
        $bank = $this->bankFieldsForWithdrawExport($item);

        return [
            dateFormatThaiBuddhist($item->withdraw_date),
            optional($item->userData)->name ?? '-',
            $item->client_name ? $item->client_name : '-',
            $bank['name'],
            $bank['account'],
            (float) $item->amount,
            $this->statusLabelForExport($item->status),
            (string) ($item->notes ?? ''),
        ];
    }

    private function buildReportExportRowsForItems(Collection $items): Collection
    {
        $rows = $items->values()->map(function (WithdrawMoney $item, int $index) {
            $g = optional(optional($item->userData)->guards);
            $bank = $this->bankFieldsForWithdrawExport($item);
            $bankInfo = trim(
                ($bank['name'] !== '-' ? $bank['name'] : '') .
                ($bank['account'] !== '-' ? ' ' . $bank['account'] : '')
            );

            return [
                $index + 1,
                formatGuardNumber($g->guard_id ?? $item->guard_id),
                optional($item->userData)->name ?? '-',
                $item->client_name ?? '-',
                dateFormatThaiBuddhist($item->withdraw_date),
                (float) $item->amount,
                $bankInfo !== '' ? $bankInfo : '-',
                $this->statusLabelForExport($item->status),
            ];
        });

        $total = $items->sum('amount');
        $rows->push([
            '',
            '',
            '',
            '',
            __('ยอดรวม'),
            (float) $total,
            '',
            '',
        ]);

        return $rows;
    }

    private function buildIndexExportRowsWithTotal(Collection $items): Collection
    {
        $rows = $items->map(fn (WithdrawMoney $i) => $this->mapIndexExportRow($i))->values();
        $total = $items->sum('amount');
        $rows->push([
            '',
            '',
            __('ยอดรวม'),
            '',
            '',
            (float) $total,
            '',
            '',
        ]);

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function buildNewTierSelectableDates(Carbon $joinDate, Carbon $today): array
    {
        $joinStart = $joinDate->copy()->startOfDay();
        $firstWeekEnd = $joinDate->copy()->addDays(6)->startOfDay();
        $cursor = $today->copy();
        if ($cursor->lt($joinStart)) {
            $cursor = $joinStart->copy();
        }
        $out = [];
        $guard = 0;
        while ($cursor->lte($firstWeekEnd) && $guard < 400) {
            $guard++;
            $out[] = $cursor->format('Y-m-d');
            $cursor->addDay();
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function buildUnderTierSelectableDates(Carbon $joinDate, Carbon $today): array
    {
        $joinStart = $joinDate->copy()->startOfDay();
        $lastUnder = $joinDate->copy()->addMonthsNoOverflow(2)->subDay()->startOfDay();
        if ($today->gt($lastUnder)) {
            return [];
        }
        $rangeStart = $today->copy();
        if ($rangeStart->lt($joinStart)) {
            $rangeStart = $joinStart->copy();
        }
        $set = [];

        $cursor = $rangeStart->copy();
        $guard = 0;
        while ($cursor->lte($lastUnder) && $guard < 400) {
            $guard++;
            $isoDow = (int) $cursor->dayOfWeekIso;
            if ($isoDow === 1 || $isoDow === 4) {
                $set[$cursor->format('Y-m-d')] = true;
            }
            $cursor->addDay();
        }

        $cursor = $rangeStart->copy();
        $guard = 0;
        while ($cursor->lte($lastUnder) && $guard < 400) {
            $guard++;
            $isoDow = (int) $cursor->dayOfWeekIso;
            if ($isoDow === 1 || $isoDow === 4) {
                foreach ([2, 1] as $sub) {
                    $adv = $cursor->copy()->subDays($sub);
                    if ($adv->gte($rangeStart) && $adv->lte($lastUnder)) {
                        $set[$adv->format('Y-m-d')] = true;
                    }
                }
            }
            $cursor->addDay();
        }

        $keys = array_keys($set);
        sort($keys);

        return $keys;
    }

    /**
     * รายการวันที่สอดคล้องกับระดับที่คาดจากวันเริ่มงานและประวัติ (เช่น ไม่แสดงวัน «ยังไม่ถึง 2 เดือน» ในช่วงที่ยังถือเป็น «พนักงานใหม่»)
     *
     * @param  list<string>  $datesYmd
     * @return list<string>
     */
    private function filterWithdrawDatesMatchingExpectedTier(int $guardUserId, Carbon $joinDate, array $datesYmd, string $expectedTier): array
    {
        $out = [];
        foreach ($datesYmd as $ymd) {
            $d = Carbon::parse($ymd)->startOfDay();
            if ($this->determineExpectedNormalTier($guardUserId, $d, $joinDate) === $expectedTier) {
                $out[] = $ymd;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function buildOverTierSelectableDates(Carbon $joinDate, Carbon $today): array
    {
        $firstOver = $joinDate->copy()->addMonthsNoOverflow(2)->startOfDay();
        $set = [];
        $startMonth = $today->copy()->startOfMonth();
        if ($startMonth->lt($firstOver->copy()->startOfMonth())) {
            $startMonth = $firstOver->copy()->startOfMonth();
        }
        for ($i = 0; $i < 6; $i++) {
            $m = $startMonth->copy()->addMonthsNoOverflow($i);
            foreach ([5, 6, 7, 20, 21, 22] as $day) {
                if (! checkdate($m->month, $day, (int) $m->year)) {
                    continue;
                }
                $dt = Carbon::parse(sprintf('%04d-%02d-%02d', (int) $m->year, (int) $m->month, $day))->startOfDay();
                if ($dt->lt($today) || $dt->lt($firstOver)) {
                    continue;
                }
                $set[$dt->format('Y-m-d')] = true;
            }
        }
        $keys = array_keys($set);
        sort($keys);

        return $keys;
    }

    /**
     * @return list<string>
     */
    private function buildOfficeSelectableDates(Carbon $today): array
    {
        $set = [];
        $firstMonday = $today->copy();
        if ((int) $firstMonday->dayOfWeekIso !== 1) {
            $firstMonday->next(Carbon::MONDAY);
        }
        for ($w = 0; $w < 16; $w++) {
            $mon = $firstMonday->copy()->addWeeks($w);
            $sat = $mon->copy()->subDays(2);
            $sun = $mon->copy()->subDays(1);
            foreach ([$sat, $sun, $mon] as $dt) {
                if ($dt->gte($today)) {
                    $set[$dt->format('Y-m-d')] = true;
                }
            }
        }
        $keys = array_keys($set);
        sort($keys);

        return $keys;
    }

    private function isSecurityGuardUser(User $user): bool
    {
        return in_array($user->type ?? '', ['security guard', 'security_guard'], true);
    }

    /**
     * รปภ. ตาม type — ผู้ใช้ type Patrol (ไม่อยู่ใน guards) — หรือมีแถว guards พร้อมวันเข้างาน
     */
    private function qualifiesForGuardWithdrawTenancy(User $user): bool
    {
        if ($this->isSecurityGuardUser($user)) {
            return true;
        }
        if ($this->isPatrolTypeUser($user)) {
            return true;
        }

        return optional($user->guards)->join_date !== null;
    }

    /** วันเริ่มงานสำหรับคำนวณเพดาน/รอบเบิก: Patrol ใช้ users.created_at — อื่น ๆ ใช้ guards.join_date */
    private function resolveGuardJoinDate(User $user): ?Carbon
    {
        if ($this->isPatrolTypeUser($user)) {
            $created = $user->created_at;

            return $created ? Carbon::parse($created)->startOfDay() : null;
        }

        $d = optional($user->guards)->join_date;
        if ($d === null) {
            return null;
        }

        return BuddhistEraYearNormalizer::joinDateYearToGregorianCarbon(
            Carbon::parse($d)->startOfDay()
        );
    }

    /** users.type = Patrol (ไม่ใช่รปภ. ใน table guards) — เปรียบเทียบแบบไม่สนตัวพิมพ์ */
    private function isPatrolTypeUser(User $user): bool
    {
        return strcasecmp(trim((string) ($user->type ?? '')), 'Patrol') === 0;
    }

    /**
     * ช่วงก่อนครบ 2 เดือน — ระดับ «ยังไม่ถึง 2 เดือน» จูนวันจันทร์/พฤหัสจากการเบิกล่วงหน้า — หลังครบ 2 เดือนและเบิกตามวันที่ 7/22 ให้จูนเป็นวันกำหนดจ่าย (รวมเบิกล่วงหน้า)
     */
    private function resolveScheduledDateForNormalEligibility(Carbon $inputDate, Carbon $joinDate): Carbon
    {
        $inputDate = $inputDate->copy()->startOfDay();
        $overTierStarts = $joinDate->copy()->addMonthsNoOverflow(2)->startOfDay();

        if ($inputDate->lt($overTierStarts)) {
            return $inputDate;
        }

        try {
            return $this->normalizeOverTwoMonthsScheduledDate($inputDate->copy());
        } catch (InvalidArgumentException) {
            return $inputDate;
        }
    }

    private function determineExpectedNormalTier(int $guardId, Carbon $scheduled, Carbon $joinDate): string
    {
        $scheduled = $scheduled->copy()->startOfDay();
        $joinStart = $joinDate->copy()->startOfDay();

        if ($scheduled->lt($joinStart)) {
            return self::TIER_UNDER_2_MONTHS;
        }

        if ($scheduled->gte($joinStart->copy()->addMonthsNoOverflow(2)->startOfDay())) {
            return self::TIER_OVER_2_MONTHS;
        }

        $firstWeekStart = $joinStart->format('Y-m-d');
        $firstWeekEndDay = $joinStart->copy()->addDays(6)->endOfDay();

        $countFirstWeek = $this->repository->countNormalWithdrawalsBetween(
            $guardId,
            $firstWeekStart,
            $joinStart->copy()->addDays(6)->format('Y-m-d')
        );

        $phaseMax = $this->maxWithdrawals('withdraw_new_phase_max', self::NEW_PHASE_MAX_WITHDRAWALS, $this->parentOfUser($guardId));
        if ($scheduled->lte($firstWeekEndDay) && $countFirstWeek < $phaseMax) {
            return self::TIER_NEW;
        }

        return self::TIER_UNDER_2_MONTHS;
    }

    /**
     * บังคับวันที่เบิกเป็นวันที่ 7 หรือ 22 เมื่อเบิกล่วงหน้า (5–6 หรือ 20–21)
     */
    private function normalizeOverTwoMonthsScheduledDate(Carbon $input): Carbon
    {
        $d = $input->copy()->startOfDay();
        $day = (int) $d->day;
        $month = (int) $d->month;
        $year = (int) $d->year;

        if ($day === 7) {
            return Carbon::createFromDate($year, $month, 7)->startOfDay();
        }
        if ($day === 22) {
            return Carbon::createFromDate($year, $month, 22)->startOfDay();
        }
        if (in_array($day, [5, 6], true)) {
            return Carbon::createFromDate($year, $month, 7)->startOfDay();
        }
        if (in_array($day, [20, 21], true)) {
            return Carbon::createFromDate($year, $month, 22)->startOfDay();
        }

        throw new InvalidArgumentException(
            'วันที่เบิกต้องเป็นวันที่ 7 หรือ 22 ของเดือน หรือเบิกล่วงหน้า 1–2 วันก่อน (วันที่ 5–6 สำหรับรอบวันที่ 7 / วันที่ 20–21 สำหรับรอบวันที่ 22)'
        );
    }

    /**
     * รปภ. ยังไม่ถึง 2 เดือน: วันจันทร์และพฤหัสบดีจ่าย — เสาร์–อาทิตย์ก่อนจันทร์ / อังคาร–พุธก่อนพฤหัสบดี เป็นการเบิกล่วงหน้า (บันทึกเป็นวันจ่ายจริง)
     *
     * @throws InvalidArgumentException
     */
    private function normalizeUnderTwoMonthsScheduledDate(Carbon $input): Carbon
    {
        $d = $input->copy()->startOfDay();
        $iso = (int) $d->dayOfWeekIso;

        return match ($iso) {
            1, 4 => $d,
            6 => $d->copy()->addDays(2)->startOfDay(),
            7 => $d->copy()->addDays(1)->startOfDay(),
            2 => $d->copy()->addDays(2)->startOfDay(),
            3 => $d->copy()->addDays(1)->startOfDay(),
            default => throw new InvalidArgumentException(
                'ช่วงยังไม่ถึง 2 เดือน: เลือกวันจันทร์หรือพฤหัสบดี หรือเบิกล่วงหน้า (เสาร์–อาทิตย์ก่อนจันทร์ / อังคาร–พุธก่อนพฤหัสบดี)'
            ),
        };
    }

    /**
     * พนักงานออฟฟิต: วันจันทร์จ่าย — เสาร์/อาทิตย์ก่อนจันทร์ถือเป็นการเบิกล่วงหน้า (วันที่บันทึกเป็นวันจันทร์)
     */
    /**
     * TOR SYS-05: เพดานจำนวนครั้งเบิกตั้งราย tenant (general settings) — ค่าว่าง/0 = default เดิม
     */
    private function maxWithdrawals(string $key, int $default, int $parentId): int
    {
        try {
            $value = (int) (GeneralSetting::getForParent($parentId)[$key] ?? 0);
        } catch (\Throwable $e) {
            return $default;
        }

        return $value > 0 ? $value : $default;
    }

    private function parentOfUser(int $userId): int
    {
        try {
            return (int) (User::query()->whereKey($userId)->value('parent_id') ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function normalizeOfficeScheduledDate(Carbon $input): Carbon
    {
        $d = $input->copy()->startOfDay();
        $isoDow = (int) $d->dayOfWeekIso;

        if ($isoDow === 1) {
            return $d;
        }
        if ($isoDow === 6) {
            return $d->copy()->addDays(2)->startOfDay();
        }
        if ($isoDow === 7) {
            return $d->copy()->addDays(1)->startOfDay();
        }

        throw new InvalidArgumentException(
            'พนักงานออฟฟิต: กำหนดวันจันทร์เป็นวันเบิก หรือเลือกวันเสาร์/อาทิตย์ก่อนวันจันทร์เพื่อเบิกล่วงหน้า'
        );
    }

    private function validateNormalWithdrawRules(int $guardId, Carbon $scheduled, float $amount, string $tier, ?int $excludeWithdrawId = null): void
    {
        $dateStr = $scheduled->format('Y-m-d');

        switch ($tier) {
            case self::TIER_NEW:
                $sameDay = (float) $this->repository->sumNormalAmountOnDate($guardId, $dateStr, $excludeWithdrawId);
                if ($sameDay + $amount > self::NEW_DAILY_CAP + 0.001) {
                    throw new InvalidArgumentException(
                        'ช่วงพนักงานใหม่เบิกได้ไม่เกิน ' . self::NEW_DAILY_CAP . ' บาทต่อวัน (รวมรายการที่รออนุมัติ/อนุมัติแล้ว)'
                    );
                }

                $weekCount = $this->repository->countNormalWithdrawalsInIsoWeek($guardId, $scheduled, $excludeWithdrawId);
                $weeklyMax = $this->maxWithdrawals('withdraw_new_weekly_max', self::NEW_MAX_WITHDRAWALS_PER_ISO_WEEK, $this->parentOfUser($guardId));
                if ($weekCount >= $weeklyMax) {
                    throw new InvalidArgumentException(
                        'ช่วงพนักงานใหม่เบิกได้ไม่เกิน ' . $weeklyMax . ' ครั้งต่อสัปดาห์'
                    );
                }

                break;

            case self::TIER_UNDER_2_MONTHS:
                $isoDow = (int) $scheduled->dayOfWeekIso;
                if (! in_array($isoDow, [1, 4], true)) {
                    throw new InvalidArgumentException(
                        'ช่วงยังไม่ถึง 2 เดือน: บันทึกวันเบิกเป็นวันจันทร์หรือพฤหัสบดี (เบิกล่วงหน้าให้เลือกเสาร์–อาทิตย์ก่อนจันทร์หรืออังคาร–พุธก่อนพฤหัสบดี)'
                    );
                }

                $payoutDaySum = (float) $this->repository->sumNormalAmountOnDate($guardId, $dateStr, $excludeWithdrawId);
                if ($payoutDaySum + $amount > self::UNDER_PERIOD_CAP + 0.001) {
                    throw new InvalidArgumentException(
                        'ช่วงยังไม่ถึง 2 เดือน: เบิกได้ไม่เกิน ' . self::UNDER_PERIOD_CAP . ' บาทต่อรอบ (จันทร์ — เบิกล่วงหน้าเสาร์–อาทิตย์ / พฤหัส — เบิกล่วงหน้าอังคาร–พุธ)'
                    );
                }

                $weekSum = (float) $this->repository->sumNormalAmountInIsoWeek($guardId, $scheduled, $excludeWithdrawId);
                if ($weekSum + $amount > self::UNDER_WEEKLY_CAP + 0.001) {
                    throw new InvalidArgumentException(
                        'ช่วงยังไม่ถึง 2 เดือน: เบิกได้ไม่เกิน ' . self::UNDER_WEEKLY_CAP . ' บาทต่อสัปดาห์'
                    );
                }

                break;

            case self::TIER_OVER_2_MONTHS:
                $dayNum = (int) $scheduled->day;
                if ($dayNum !== 7 && $dayNum !== 22) {
                    throw new InvalidArgumentException(
                        'ช่วง 2 เดือนขึ้นไป: บันทึกวันเบิกเป็นวันที่ 7 หรือ 22 (เบิกล่วงหน้าให้เลือกวันที่ 5–6 หรือ 20–21)'
                    );
                }

                $weekSum = (float) $this->repository->sumNormalAmountInIsoWeek($guardId, $scheduled, $excludeWithdrawId);
                if ($weekSum + $amount > self::OVER_WEEKLY_CAP + 0.001) {
                    throw new InvalidArgumentException(
                        'ช่วง 2 เดือนขึ้นไป: เบิกได้ไม่เกิน ' . self::OVER_WEEKLY_CAP . ' บาทต่อสัปดาห์'
                    );
                }

                break;

            default:
                throw new InvalidArgumentException('ระดับพนักงานไม่ถูกต้อง');
        }
    }

    private function tierMismatchMessage(string $expectedTier): string
    {
        $label = match ($expectedTier) {
            self::TIER_NEW => 'พนักงานใหม่ (ช่วง 7 วันแรก และยังเบิกไม่ครบ 7 ครั้งในช่วงนั้น)',
            self::TIER_UNDER_2_MONTHS => 'เข้างานยังไม่ถึง 2 เดือน',
            self::TIER_OVER_2_MONTHS => 'เข้างาน 2 เดือนขึ้นไป',
            default => $expectedTier,
        };

        return 'ระดับพนักงานไม่ตรงกับวันเริ่มงานและประวัติการเบิก — ควรเลือก: ' . $label;
    }

    private function statusLabelForExport(?string $status): string
    {
        return match ($status) {
            'Pending' => __('รออนุมัติ'),
            'Approved' => __('อนุมัติแล้ว'),
            default => __('ไม่อนุมัติ'),
        };
    }

    /**
     * ประวัติรวมเบิกเงิน + สำรองที่ผู้ใช้สร้าง (มือถือรปภ.)
     *
     * @return Collection<int, WithdrawMoneyUnifiedIndexRow>
     */
    public function getMobileSelfHistoryRows(
        int $parentId,
        int $userId,
        ?string $status = null,
        ?string $withdrawalType = null
    ): Collection {
        $rows = collect();

        if ($this->shouldIncludeWithdrawOnIndex($withdrawalType)) {
            foreach ($this->getWithdrawalsForIndex(
                $parentId,
                $userId,
                $status,
                $this->withdrawTypeFilterForQuery($withdrawalType)
            ) as $item) {
                $rows->push(new WithdrawMoneyUnifiedIndexRow(
                    source: 'withdraw',
                    id: (int) $item->id,
                    date: $item->withdraw_date,
                    employeeName: $item->userData->name ?? null,
                    clientName: $item->client_name ?: null,
                    typeKey: (string) ($item->withdrawal_type ?? WithdrawMoney::TYPE_NORMAL),
                    amount: (float) $item->amount,
                    status: (string) $item->status,
                    tier: $item->tier,
                    withdrawalType: $item->withdrawal_type,
                ));
            }
        }

        if ($this->shouldIncludeReserveOnIndex($withdrawalType, null)) {
            foreach ($this->reserveMoneyService->getRecordsForUserHistory(
                $parentId,
                $userId,
                $this->reserveTypeFilterForQuery($withdrawalType),
                $status
            ) as $record) {
                $rows->push(new WithdrawMoneyUnifiedIndexRow(
                    source: 'reserve',
                    id: (int) $record->id,
                    date: $record->reserve_date,
                    employeeName: $record->requester_name,
                    clientName: null,
                    typeKey: $record->type === ReserveMoney::TYPE_FUEL
                        ? self::FILTER_RESERVE_FUEL
                        : self::FILTER_RESERVE_GENERAL,
                    amount: (float) $record->total_amount,
                    status: $record->isApproved() ? 'Approved' : 'Pending',
                ));
            }
        }

        return $rows->sortByDesc(function (WithdrawMoneyUnifiedIndexRow $row) {
            if ($row->date instanceof \Carbon\CarbonInterface) {
                return $row->date->format('Y-m-d') . sprintf('%010d', $row->id);
            }
            $d = $row->date ? Carbon::parse($row->date)->format('Y-m-d') : '0000-00-00';

            return $d . sprintf('%010d', $row->id);
        })->values();
    }

    /**
     * รายการรวมเบิกเงิน + สำรองสำหรับหน้า index (เรียงวันที่ล่าสุดก่อน)
     *
     * @return Collection<int, WithdrawMoneyUnifiedIndexRow>
     */
    public function getUnifiedIndexRows(
        int $parentId,
        $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null,
        bool $includeReserve = true
    ): Collection {
        $rows = collect();

        if ($this->shouldIncludeWithdrawOnIndex($withdrawalType)) {
            $guardForWithdraw = ($guardId !== null && $guardId !== '') ? $guardId : null;
            foreach ($this->getWithdrawalsForIndex(
                $parentId,
                $guardForWithdraw,
                $status,
                $this->withdrawTypeFilterForQuery($withdrawalType),
                $startDate,
                $endDate
            ) as $item) {
                $rows->push(new WithdrawMoneyUnifiedIndexRow(
                    source: 'withdraw',
                    id: (int) $item->id,
                    date: $item->withdraw_date,
                    employeeName: $item->userData->name ?? null,
                    clientName: $item->client_name ?: null,
                    typeKey: (string) ($item->withdrawal_type ?? WithdrawMoney::TYPE_NORMAL),
                    amount: (float) $item->amount,
                    status: (string) $item->status,
                    tier: $item->tier,
                    withdrawalType: $item->withdrawal_type,
                ));
            }
        }

        if ($includeReserve && $this->shouldIncludeReserveOnIndex($withdrawalType, $guardId)) {
            $reserveTypeFilter = $this->reserveTypeFilterForQuery($withdrawalType);
            foreach ($this->reserveMoneyService->getRecordsForWithdrawMoneyIndex(
                $parentId,
                $reserveTypeFilter,
                $status,
                $startDate,
                $endDate
            ) as $record) {
                $rows->push(new WithdrawMoneyUnifiedIndexRow(
                    source: 'reserve',
                    id: (int) $record->id,
                    date: $record->reserve_date,
                    employeeName: $record->requester_name,
                    clientName: null,
                    typeKey: $record->type === ReserveMoney::TYPE_FUEL
                        ? self::FILTER_RESERVE_FUEL
                        : self::FILTER_RESERVE_GENERAL,
                    amount: (float) $record->total_amount,
                    status: $record->isApproved() ? 'Approved' : 'Pending',
                ));
            }
        }

        return $rows->sortByDesc(function (WithdrawMoneyUnifiedIndexRow $row) {
            if ($row->date instanceof \Carbon\CarbonInterface) {
                return $row->date->format('Y-m-d') . sprintf('%010d', $row->id);
            }
            $d = $row->date ? Carbon::parse($row->date)->format('Y-m-d') : '0000-00-00';

            return $d . sprintf('%010d', $row->id);
        })->values();
    }

    public function paginateUnifiedIndexRows(
        int $parentId,
        $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null,
        bool $includeReserve = true
    ): \Illuminate\Pagination\LengthAwarePaginator {
        $rows = $this->getUnifiedIndexRows(
            $parentId,
            $guardId,
            $status,
            $withdrawalType,
            $startDate,
            $endDate,
            $includeReserve
        );
        $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = datatableListPerPage();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    public function sumUnifiedIndexAmount(
        int $parentId,
        $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null,
        bool $includeReserve = true
    ): float {
        $withdrawSum = $this->shouldIncludeWithdrawOnIndex($withdrawalType)
            ? $this->sumAmountForIndex(
                $parentId,
                ($guardId !== null && $guardId !== '') ? $guardId : null,
                $status,
                $this->withdrawTypeFilterForQuery($withdrawalType),
                $startDate,
                $endDate
            )
            : 0.0;

        $reserveSum = ($includeReserve && $this->shouldIncludeReserveOnIndex($withdrawalType, $guardId))
            ? $this->reserveMoneyService->sumAmountForWithdrawMoneyIndex(
                $parentId,
                $this->reserveTypeFilterForQuery($withdrawalType),
                $status,
                $startDate,
                $endDate
            )
            : 0.0;

        return $withdrawSum + $reserveSum;
    }

    private function shouldIncludeWithdrawOnIndex(?string $withdrawalType): bool
    {
        if ($withdrawalType === null || $withdrawalType === '') {
            return true;
        }

        return in_array($withdrawalType, self::WITHDRAW_INDEX_TYPES, true);
    }

    private function shouldIncludeReserveOnIndex(?string $withdrawalType, $guardId): bool
    {
        if ($guardId !== null && $guardId !== '') {
            return false;
        }

        if ($withdrawalType === null || $withdrawalType === '') {
            return true;
        }

        return in_array($withdrawalType, [self::FILTER_RESERVE_GENERAL, self::FILTER_RESERVE_FUEL], true);
    }

    private function withdrawTypeFilterForQuery(?string $withdrawalType): ?string
    {
        if ($withdrawalType === null || $withdrawalType === '') {
            return null;
        }

        return in_array($withdrawalType, self::WITHDRAW_INDEX_TYPES, true) ? $withdrawalType : null;
    }

    private function reserveTypeFilterForQuery(?string $withdrawalType): ?string
    {
        if ($withdrawalType === self::FILTER_RESERVE_GENERAL || $withdrawalType === self::FILTER_RESERVE_FUEL) {
            return $withdrawalType;
        }

        return null;
    }
}

