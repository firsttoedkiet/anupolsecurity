<?php

namespace Tests\Feature;

use App\Models\ClientLocation;
use App\Models\GeneralSetting;
use App\Models\User;
use App\Support\HolidayCatalog;
use App\Support\HolidayPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TOR SYS-05b (batch 7.3): วันหยุด — catalog + กติกา owner
 * (ออฟฟิศหยุดอัตโนมัติ/ยกเว้นตาม type, หน้างานตัดสินด้วย toggle, ป้ายอย่างเดียวไม่บล็อก)
 */
class HolidayPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        HolidayCatalog::flushCache();
    }

    private function setHolidayTenant(int $parentId, array $holidays, array $workPositions = []): void
    {
        GeneralSetting::updateOrCreate(
            ['parent_id' => $parentId],
            [
                'holidays' => json_encode($holidays, JSON_UNESCAPED_UNICODE),
                'holiday_work_positions' => $workPositions !== [] ? json_encode($workPositions, JSON_UNESCAPED_UNICODE) : null,
            ]
        );
        HolidayCatalog::flushCache();
    }

    public function test_holiday_catalog_normalizes_and_detects(): void
    {
        $this->setHolidayTenant(1, [
            ['date' => '2026-01-01', 'name' => 'วันขึ้นปีใหม่'],
            ['date' => '2026-01-01', 'name' => 'ซ้ำต้องหาย'],
            ['date' => 'bad-date', 'name' => 'เสีย'],
            ['date' => '2026-04-13', 'name' => 'สงกรานต์'],
        ]);

        $rows = HolidayCatalog::rows(1);
        $this->assertCount(2, $rows, 'utc-date เดียวกันต้อง dedup + แถว invalid ตก');
        $this->assertSame('2026-01-01', $rows[0]['date']);
        $this->assertTrue(HolidayCatalog::isHoliday('2026-04-13', 1));
        $this->assertFalse(HolidayCatalog::isHoliday('2026-04-14', 1));
        $this->assertSame('สงกรานต์', HolidayCatalog::name('2026-04-13', 1));
        $this->assertCount(2, HolidayCatalog::forYear(2026, 1));
        $this->assertCount(0, HolidayCatalog::forYear(2027, 1));
    }

    public function test_office_user_auto_holiday_but_exempt_type_works(): void
    {
        $this->setHolidayTenant(7, [
            ['date' => '2026-12-10', 'name' => 'วันหยุดบริษัท'],
        ], ['Finance']);

        $office = (object) ['type' => 'employee', 'parent_id' => 7];
        $finance = (object) ['type' => 'Finance', 'parent_id' => 7];

        $this->assertTrue(
            HolidayPolicy::isNonWorkingDay($office, '2026-12-10', null, 7),
            'พนักงานออฟฟิศ = หยุดอัตโนมัติ'
        );
        $this->assertFalse(
            HolidayPolicy::isNonWorkingDay($finance, '2026-12-10', null, 7),
            'ตำแหน่งที่ owner ติ๊กยกเว้น = ทำงานปกติ'
        );
        // วันธรรมดา = ทำงานทุกคน
        $this->assertFalse(HolidayPolicy::isNonWorkingDay($office, '2026-12-11', null, 7));
    }

    public function test_field_user_follows_site_toggle(): void
    {
        $this->setHolidayTenant(7, [['date' => '2026-05-01', 'name' => 'วันแรงงาน']]);

        $guard = (object) ['type' => 'security guard', 'parent_id' => 7];
        $openSite = new ClientLocation(['open_on_public_holidays' => true]);
        $closedSite = new ClientLocation(['open_on_public_holidays' => false]);

        $this->assertFalse(
            HolidayPolicy::isNonWorkingDay($guard, '2026-05-01', $openSite, 7),
            'หน้างานเปิด = รปภ. ทำงานปกติ (คำสั่ง owner ข้อ 2)'
        );
        $this->assertTrue(
            HolidayPolicy::isNonWorkingDay($guard, '2026-05-01', $closedSite, 7),
            'หน้างานปิด = นับเป็นวันหยุด'
        );
        // ไม่มีบริบทหน้างาน: สายหน้างานคงพฤติกรรมเดิม (ทำงาน) — ไม่ไปนับหยุดมั่ว
        $this->assertFalse(HolidayPolicy::isNonWorkingDay($guard, '2026-05-01', null, 7));
    }

    public function test_site_toggle_defaults_to_open(): void
    {
        $fresh = new ClientLocation();
        $this->assertTrue($fresh->openOnPublicHolidays(), 'ค่าเริ่มต้นต้องเปิด = พฤติกรรมเดิมก่อน batch 7.3');

        $closed = new ClientLocation(['open_on_public_holidays' => false]);
        $this->assertFalse($closed->openOnPublicHolidays());
    }

    public function test_work_positions_normalization_blocks_privileged_types(): void
    {
        $clean = HolidayPolicy::normalizeWorkPositions([
            'Finance', 'owner', 'super admin', 'client', '', '  HR  ', 'Finance',
        ]);

        $this->assertSame(['Finance', 'HR'], $clean, 'ตัดบัญชีบริหาร/client/ค่าว่าง และ dedup');
    }

    public function test_empty_settings_mean_everything_is_working_day(): void
    {
        $this->setHolidayTenant(9, []);

        $office = (object) ['type' => 'employee', 'parent_id' => 9];
        $this->assertFalse(
            HolidayPolicy::isNonWorkingDay($office, '2026-12-10', null, 9),
            'ไม่มี catalog = ระบบต้องเหมือนเดิมเป๊ะ (rollout ปลอดภัย)'
        );
    }

    /** batch 7.3e: ผู้ใช้พิมพ์ปี พ.ศ. ในช่องวันที่ — ต้องแปลงเป็น ค.ศ. แล้วเก็บได้ */
    public function test_holiday_catalog_accepts_buddhist_era_year_input(): void
    {
        $rows = [
            ['date' => '2569-12-31', 'name' => 'วันสิ้นปี'],   // พ.ศ.
            ['date' => '2027-01-01', 'name' => 'ขึ้นปีใหม่'], // ค.ศ.
            ['date' => '2570-01-01', 'name' => 'ซ้ำ ค.ศ. 2027'], // พ.ศ. ที่แปลงแล้วชนกับแถวแรก
        ];
        $clean = HolidayCatalog::normalizeRows($rows);

        $this->assertCount(2, $clean);
        $this->assertSame('2026-12-31', $clean[0]['date']);
        $this->assertSame('2027-01-01', $clean[1]['date']);

        $reasons = HolidayCatalog::droppedReasons($rows);
        $this->assertSame(0, $reasons['no_date']);
        $this->assertSame(1, $reasons['dup']);
    }
}
