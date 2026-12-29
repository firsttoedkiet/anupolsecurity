<?php

namespace Tests\Feature;

use App\Models\ClientLocation;
use App\Models\ClientUserAssignment;
use App\Models\GeneralSetting;
use App\Models\Leave;
use App\Models\PayRoll;
use App\Models\User;
use App\Models\UserTimeAttendance;
use App\Services\HolidayPaySuggestion;
use App\Support\HolidayCatalog;
use App\Support\HolidayPayRules;
use App\Support\HolidayWorkCounter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * TOR SYS-05.7: ค่าจ้างเมื่อทำงานในวันหยุด
 * - ตัวคูณตั้งได้จากหน้าตั้งค่ากลาง (default ตามกฎหมาย 2/3/2, clamp 0–10, ล้าง = default)
 * - ตัวนับวันหยุดที่ทำงานจริงตาม assignment/ลงเวลา + ตัดวันลาที่อนุมัติแล้ว
 * - ค่าแนะนำบนสลิปเติมเฉพาะช่องว่าง/0 และไม่ทับค่าที่บันทึกเอง
 */
class HolidayPayTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    private int $parentId;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        $ownerRole->givePermissionTo(
            \Spatie\Permission\Models\Permission::firstOrCreate([
                'name' => 'manage general settings page',
                'guard_name' => 'web',
            ])
        );
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->owner = User::find(1);
        $this->parentId = (int) $this->owner->id;

        HolidayCatalog::flushCache();
        GeneralSetting::updateOrCreate(
            ['parent_id' => $this->parentId],
            ['holiday_pay_rules' => null]
        );
    }

    protected function tearDown(): void
    {
        HolidayCatalog::flushCache();

        parent::tearDown();
    }

    private function saveRules(array $rules): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['holiday_pay_rules' => $rules])
            ->assertRedirect(route('general-settings.index'));
    }

    private function rawRules(): ?string
    {
        return GeneralSetting::query()->where('parent_id', $this->parentId)->value('holiday_pay_rules');
    }

    private function setHolidaysAndPositions(array $holidays, array $workPositions = []): void
    {
        GeneralSetting::updateOrCreate(
            ['parent_id' => $this->parentId],
            [
                'holidays' => json_encode($holidays, JSON_UNESCAPED_UNICODE),
                'holiday_work_positions' => $workPositions !== []
                    ? json_encode($workPositions, JSON_UNESCAPED_UNICODE)
                    : null,
                'rate_hourly' => '100',
            ]
        );
        HolidayCatalog::flushCache();
    }

    private function makeUser(string $type, string $label): User
    {
        return User::forceCreate([
            'name' => $label,
            'email' => strtolower($label) . '-' . uniqid() . '@example.test',
            'password' => bcrypt('secret-not-used'),
            'type' => $type,
            'parent_id' => $this->parentId,
            'lang' => 'thai',
            'is_active' => 1,
            'email_verified_at' => now(),
        ]);
    }

    private function makeLocation(bool $openOnHolidays, string $name): ClientLocation
    {
        return ClientLocation::create([
            'parent_id' => $this->parentId,
            'client_id' => 0,
            'site_name' => $name,
            'location' => $name,
            'open_on_public_holidays' => $openOnHolidays,
        ]);
    }

    private function assign(User $user, ?ClientLocation $location, string $from = '2026-05-01', string $to = '2026-05-31'): ClientUserAssignment
    {
        return ClientUserAssignment::create([
            'parent_id' => $this->parentId,
            'user_id' => (int) $user->id,
            'client_id' => 0,
            'start_date' => $from,
            'end_date' => $to,
            'location' => $location?->id,
        ]);
    }

    public function test_rules_default_to_statutory_multipliers_and_are_clamped(): void
    {
        $this->assertSame(
            ['daily_multiplier' => 2.0, 'holiday_ot_multiplier' => 3.0, 'monthly_multiplier' => 2.0],
            HolidayPayRules::get($this->parentId)
        );

        $this->saveRules([
            'daily_multiplier' => '99',
            'holiday_ot_multiplier' => '-2',
            'monthly_multiplier' => 'ไม่ใช่ตัวเลข',
        ]);

        $rules = HolidayPayRules::get($this->parentId);
        $this->assertSame(10.0, $rules['daily_multiplier'], 'เกินเพดานต้องถูก clamp เป็น 10');
        $this->assertSame(0.0, $rules['holiday_ot_multiplier'], 'ค่าติดลบต้องถูก clamp เป็น 0');
        $this->assertSame(2.0, $rules['monthly_multiplier'], 'ค่าที่ไม่ใช่ตัวเลข = default ของ key นั้น');
    }

    public function test_rules_can_be_saved_and_cleared_from_general_settings(): void
    {
        $this->saveRules([
            'daily_multiplier' => '2.50',
            'holiday_ot_multiplier' => '3.50',
            'monthly_multiplier' => '1.75',
        ]);

        $this->assertSame(2.5, HolidayPayRules::get($this->parentId)['daily_multiplier']);
        $this->assertNotNull($this->rawRules());

        // ล้างช่องทั้งหมด = คืนค่า default ตามกฎหมาย
        $this->saveRules([
            'daily_multiplier' => '',
            'holiday_ot_multiplier' => '',
            'monthly_multiplier' => '',
        ]);

        $this->assertNull($this->rawRules());
        $this->assertSame(HolidayPayRules::DEFAULTS, HolidayPayRules::get($this->parentId));
    }

    public function test_raw_json_post_cannot_change_rules(): void
    {
        $this->saveRules(['daily_multiplier' => '2.50']);
        $before = $this->rawRules();

        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), [
                'holiday_pay_rules' => '{"daily_multiplier":9,"holiday_ot_multiplier":9,"monthly_multiplier":9}',
            ])
            ->assertRedirect(route('general-settings.index'));

        $this->assertSame($before, $this->rawRules(), 'ค่า JSON ที่ยิงตรงต้องไม่ถูกบันทึก');
        $this->assertSame(2.5, HolidayPayRules::get($this->parentId)['daily_multiplier']);
    }

    public function test_counter_counts_only_holiday_days_the_user_actually_worked(): void
    {
        $this->setHolidaysAndPositions([
            ['date' => '2026-05-01', 'name' => 'วันแรงงาน'],
            ['date' => '2026-05-02', 'name' => 'วันหยุดบริษัท'],
        ]);

        $openSite = $this->makeLocation(true, 'ไซต์เปิดทำการ');
        $closedSite = $this->makeLocation(false, 'ไซต์ปิดทำการ');

        $guardOpen = $this->makeUser('security guard', 'GuardOpen');
        $guardClosed = $this->makeUser('security guard', 'GuardClosed');
        $officeExempt = $this->makeUser('employee', 'OfficeExempt');
        $officeAttended = $this->makeUser('employee', 'OfficeAttended');

        $this->assign($guardOpen, $openSite);
        $this->assign($guardClosed, $closedSite);
        $this->assign($officeExempt, null);

        // ตำแหน่งออฟฟิศที่ owner ติ๊ก "ต้องทำงานวันหยุด"
        GeneralSetting::query()->where('parent_id', $this->parentId)->update([
            'holiday_work_positions' => json_encode(['employee'], JSON_UNESCAPED_UNICODE),
        ]);
        HolidayCatalog::flushCache();

        // พนักงานออฟฟิศที่ไม่มี assignment แต่มีหลักฐานลงเวลาจริงในวันหยุด
        UserTimeAttendance::create([
            'parent_id' => $this->parentId,
            'user_id' => (int) $officeAttended->id,
            'attendance_date' => '2026-05-01',
            'time_start' => '08:00',
            'time_end' => '17:00',
            'generate_payroll' => 0,
        ]);

        $counter = app(HolidayWorkCounter::class);

        $open = $counter->count($guardOpen, '2026-05-01', '2026-05-31', $this->parentId);
        $this->assertSame(2, $open['days'], 'หน้างานเปิด = ทำงานทั้ง 2 วันหยุด');
        $this->assertSame(['2026-05-01', '2026-05-02'], $open['dates']);
        $this->assertSame('วันแรงงาน', $open['names']['2026-05-01']);

        // วันที่ไม่ใช่วันหยุด (2026-05-03) ต้องไม่ถูกนับ แม้ assignment ครอบอยู่
        $this->assertNotContains('2026-05-03', $open['dates']);

        $closed = $counter->count($guardClosed, '2026-05-01', '2026-05-31', $this->parentId);
        $this->assertSame(0, $closed['days'], 'หน้างานปิด = วันนั้นเป็นวันหยุด ไม่นับว่าทำงาน');

        $exempt = $counter->count($officeExempt, '2026-05-01', '2026-05-31', $this->parentId);
        $this->assertSame(2, $exempt['days'], 'ตำแหน่งที่ต้องทำงานวันหยุด = นับ');

        $attended = $counter->count($officeAttended, '2026-05-01', '2026-05-31', $this->parentId);
        $this->assertSame(1, $attended['days'], 'หลักฐานลงเวลาจริงชนะกติกาวันหยุด');
        $this->assertSame(['2026-05-01'], $attended['dates']);

        // ใบลาหยุดเต็มวันที่อนุมัติแล้วต้องไม่ถูกนับ
        Leave::create([
            'guard_id' => (int) $guardOpen->id,
            'parent_id' => $this->parentId,
            'leave_type' => 'ลาพักร้อน',
            'leave_unit' => 'day',
            'start_date' => '2026-05-02',
            'end_date' => '2026-05-02',
            'total_days' => 1,
            'status' => 'Approved',
        ]);

        $afterLeave = $counter->count($guardOpen, '2026-05-01', '2026-05-31', $this->parentId);
        $this->assertSame(1, $afterLeave['days'], 'วันลาที่อนุมัติเต็มวันต้องถูกตัดออก');
        $this->assertSame(['2026-05-01'], $afterLeave['dates']);
    }

    public function test_suggestion_fills_zero_slip_and_never_overwrites_saved_value(): void
    {
        $this->setHolidaysAndPositions([
            ['date' => '2026-05-01', 'name' => 'วันแรงงาน'],
            ['date' => '2026-05-02', 'name' => 'วันหยุดบริษัท'],
        ]);

        $guard = $this->makeUser('security guard', 'GuardSuggestion');
        $this->assign($guard, $this->makeLocation(true, 'ไซต์เปิดทำการ'));

        $emptySlip = PayRoll::create([
            'payroll_id' => 9001,
            'date_type' => 'manually',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
            'guard_id' => (int) $guard->id,
            'payroll_kind' => 'guard',
            'salary' => '0',
            'parent_id' => $this->parentId,
            'status' => 'Unpaid',
            'slip_holiday_pay' => 0,
        ]);

        $suggestion = app(HolidayPaySuggestion::class)->applyIfEmpty($emptySlip);

        // rate_hourly 100 × 8 ชม. = ค่าจ้างรายวัน 800, ทำงาน 2 วัน, default 2 เท่า → จ่ายเพิ่ม 1 เท่า
        $this->assertNotNull($suggestion);
        $this->assertSame(2, $suggestion['days']);
        $this->assertSame(800.0, $suggestion['daily_wage']);
        $this->assertSame(1.0, $suggestion['factor']);
        $this->assertSame(1600.0, $suggestion['amount']);
        $this->assertSame('1600.00', (string) $emptySlip->refresh()->slip_holiday_pay);

        $manualSlip = PayRoll::create([
            'payroll_id' => 9002,
            'date_type' => 'manually',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
            'guard_id' => (int) $guard->id,
            'payroll_kind' => 'guard',
            'salary' => '0',
            'parent_id' => $this->parentId,
            'status' => 'Unpaid',
            'slip_holiday_pay' => 500,
        ]);

        $this->assertNull(
            app(HolidayPaySuggestion::class)->applyIfEmpty($manualSlip),
            'ค่าที่บันทึกเองต้องไม่ถูกทับ'
        );
        $this->assertSame('500.00', (string) $manualSlip->refresh()->slip_holiday_pay);
    }

    public function test_suggestion_is_scaled_by_the_configured_multiplier(): void
    {
        $this->setHolidaysAndPositions([['date' => '2026-05-01', 'name' => 'วันแรงงาน']]);
        $this->saveRules(['daily_multiplier' => '3']);

        $guard = $this->makeUser('security guard', 'GuardTriple');
        $this->assign($guard, $this->makeLocation(true, 'ไซต์เปิดทำการ'));

        $slip = PayRoll::create([
            'payroll_id' => 9003,
            'date_type' => 'manually',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
            'guard_id' => (int) $guard->id,
            'payroll_kind' => 'guard',
            'salary' => '0',
            'parent_id' => $this->parentId,
            'status' => 'Unpaid',
            'slip_holiday_pay' => 0,
        ]);

        $suggestion = app(HolidayPaySuggestion::class)->applyIfEmpty($slip);

        $this->assertNotNull($suggestion);
        // 800 × (3 − 1) = 1600
        $this->assertSame(2.0, $suggestion['factor']);
        $this->assertSame(1600.0, $suggestion['amount']);
    }
}
